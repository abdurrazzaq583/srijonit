<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\AccessPoint;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Services\MikroTikService;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hotspot user (huser) creation with automatic invoice/voucher receipt.
 * Combines the prototype's "Create Hotspot User" + "Hotspot Users" pages with
 * the existing reseller client, MikroTik and invoice plumbing.
 */
class ResellerHotspotUserController extends Controller
{
    public function __construct(
        private ResellerService $resellerService,
        private MikroTikService $mikrotikService
    ) {}

    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        $query = Client::query()
            ->whereIn('reseller_id', $branchIds)
            ->with(['sellingPackage', 'package', 'router', 'reseller:id,full_name,parent_id']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', '%'.$search.'%')
                    ->orWhere('full_name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('client_id', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('zone')) {
            $query->where('zone', $request->input('zone'));
        }

        if ($request->filled('package')) {
            $query->where('selling_package_id', $request->input('package'));
        }

        if ($request->filled('status')) {
            $request->input('status') === 'active'
                ? $query->where('is_active', true)->where(fn ($q) => $q->whereNull('expire_at')->orWhere('expire_at', '>', now()))
                : $query->where(fn ($q) => $q->where('is_active', false)->orWhere('expire_at', '<=', now()));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $clients = $query->latest('id')->paginate(20)->withQueryString();

        $invoices = ClientInvoice::query()
            ->whereIn('client_id', $clients->pluck('id'))
            ->latest('id')
            ->get()
            ->keyBy('client_id');

        $totals = [
            'count' => Client::whereIn('reseller_id', $branchIds)->count(),
            'bill' => (float) ClientInvoice::whereIn('reseller_id', $branchIds)->sum('amount'),
            'cost' => (float) ClientInvoice::whereIn('reseller_id', $branchIds)->sum('cost_amount'),
        ];

        $zones = $this->zones($reseller, $branchIds);
        $packages = $this->packagesFor($reseller);

        return view('reseller.hotspot-users.index', compact('reseller', 'clients', 'invoices', 'totals', 'zones', 'packages'));
    }

    public function create()
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        $packages = $this->packagesFor($reseller);

        $routers = Router::where('admin_id', $reseller->admin_id)
            ->when($reseller->allowedRouterIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $zones = $this->zones($reseller, $branchIds);
        $nextUsername = $this->nextUsername($reseller);

        $latestReceipt = session('hotspot_receipt');

        return view('reseller.hotspot-users.create', compact(
            'reseller',
            'packages',
            'routers',
            'zones',
            'nextUsername',
            'latestReceipt'
        ));
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        if (! $reseller->status) {
            return back()->with('error', 'Your account is inactive. Contact your upline to unlock it.')->withInput();
        }

        $data = $request->validate([
            'selling_package_id' => ['required', 'integer', 'exists:selling_packages,id'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:clients,username'],
            'password' => ['required', 'string', 'min:4', 'max:60'],
            'phone' => ['required', 'string', 'max:30'],
            'full_name' => ['nullable', 'string', 'max:120'],
            'zone' => ['required', 'string', 'max:60'],
            'router_id' => ['nullable', 'integer', 'exists:routers,id'],
            'hotspot_server' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'in:cash,balance'],
        ]);

        $sellingPackage = SellingPackage::with('basePackage')
            ->where('admin_id', $reseller->admin_id)
            ->find($request->integer('selling_package_id'));

        if (! $sellingPackage) {
            return back()->with('error', 'Invalid package for your account.')->withInput();
        }

        $allowed = $reseller->allowedSellingPackageIds();
        if ($allowed !== null && ! in_array((int) $sellingPackage->id, $allowed, true)) {
            return back()->with('error', 'This package is not assigned to you.')->withInput();
        }

        $prices = $this->pricesFor($reseller, $sellingPackage);
        $cost = $prices['buy_price'];
        $bill = $prices['regular_price'];

        if (! $reseller->fresh()->hasCredit($cost, false)) {
            return back()
                ->with('error', 'Insufficient balance. Needed ৳'.number_format($cost, 2).', available ৳'.number_format((float) $reseller->balance, 2).'. Please recharge.')
                ->withInput();
        }

        if ($request->filled('router_id')) {
            $allowedRouters = $reseller->allowedRouterIds();
            if ($allowedRouters !== null && ! in_array((int) $request->router_id, $allowedRouters, true)) {
                return back()->with('error', 'This router is not assigned to you.')->withInput();
            }
        }

        $basePackage = $sellingPackage->basePackage;
        $expireAt = $sellingPackage->nextExpiry(now());

        [$client, $invoice] = DB::transaction(function () use ($reseller, $data, $sellingPackage, $basePackage, $expireAt, $bill, $cost) {
            $client = Client::create([
                'admin_id' => $reseller->admin_id,
                'reseller_id' => $reseller->id,
                'client_id' => $reseller->usesIdPattern()
                    ? $reseller->generateClientId()
                    : 'USR-'.strtoupper(Str::random(8)),
                'username' => $data['username'],
                'password' => $data['password'],
                'full_name' => $data['full_name'] ?: $data['username'],
                'phone' => $data['phone'],
                'zone' => $data['zone'],
                'selling_package_id' => $sellingPackage->id,
                'package_id' => $basePackage?->id,
                'router_id' => $data['router_id'] ?? null,
                'hotspot_server' => $data['hotspot_server'] ?? null,
                // clients.registered_by enum only allows admin/self/voucher/self_registration;
                // reseller-created users are recorded as manually added ('admin').
                'registered_by' => 'admin',
                'expire_at' => $expireAt,
                'status' => 'active',
                'speed_profile' => $basePackage?->user_profile,
            ]);

            if ($cost > 0) {
                $this->resellerService->debitBalance(
                    $reseller,
                    $cost,
                    'HUSER-'.$client->client_id,
                    'auto',
                    'Hotspot user created: '.$client->username,
                    (int) $reseller->id,
                    false
                );
            }

            $invoice = ClientInvoice::create([
                'admin_id' => $reseller->admin_id,
                'client_id' => $client->id,
                'reseller_id' => $reseller->id,
                'package_id' => $basePackage?->id,
                'selling_package_id' => $sellingPackage->id,
                'router_id' => $client->router_id,
                'invoice_no' => 'HS-'.$client->id.'-'.now()->format('ymdHis'),
                'period_start' => now()->toDateString(),
                'period_end' => $expireAt->toDateString(),
                'due_date' => now()->toDateString(),
                'amount' => $bill,
                'cost_amount' => $cost,
                'paid_amount' => $data['payment_method'] === 'cash' ? $bill : 0,
                'status' => $data['payment_method'] === 'cash' ? ClientInvoice::STATUS_PAID : ClientInvoice::STATUS_UNPAID,
                'payment_method' => $data['payment_method'],
                'generated_at' => now(),
                'paid_at' => $data['payment_method'] === 'cash' ? now() : null,
                'note' => 'Hotspot user created by '.$reseller->full_name,
            ]);

            return [$client, $invoice];
        });

        $this->bindToRouter($client, $sellingPackage, $basePackage, $data);

        return redirect()->route('reseller.hotspot-users.create')->with([
            'success' => 'Hotspot user "'.$client->username.'" created. ৳'.number_format($cost, 2).' deducted from your balance.',
            'hotspot_receipt' => [
                'username' => $client->username,
                'password' => $data['password'],
                'invoice_no' => $invoice->invoice_no,
                'zone' => $client->zone,
                'phone' => $client->phone,
                'package' => $sellingPackage->name,
                'bill' => $bill,
                'cost' => $cost,
                'profit' => round($bill - $cost, 2),
                'invoice_date' => $client->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i'),
                'expiry_date' => $expireAt->format('Y-m-d H:i'),
                'created_by' => $reseller->full_name.' ('.$reseller->tierLabel().')',
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        $clients = Client::whereIn('reseller_id', $branchIds)
            ->with(['sellingPackage', 'reseller:id,full_name'])
            ->orderByDesc('id')
            ->get();

        $invoices = ClientInvoice::whereIn('client_id', $clients->pluck('id'))
            ->latest('id')
            ->get()
            ->keyBy('client_id');

        $filename = 'hotspot-users-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($clients, $invoices) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice No', 'Hotspot User', 'Zone', 'Mobile', 'Package', 'Expiry', 'Bill', 'Buy Cost', 'Profit', 'Created By', 'Status']);

            foreach ($clients as $client) {
                $invoice = $invoices[$client->id] ?? null;
                fputcsv($out, [
                    $invoice?->invoice_no ?? '—',
                    $client->username,
                    $client->zone ?? '—',
                    $client->phone ?? '—',
                    $client->sellingPackage?->name ?? '—',
                    $client->expire_at?->format('Y-m-d H:i') ?? '—',
                    number_format((float) ($invoice?->amount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice?->cost_amount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice?->profit ?? 0), 2, '.', ''),
                    $client->reseller?->full_name ?? '—',
                    $client->isActive() ? 'Active' : 'Inactive',
                ]);
            }

            fclose($out);
        }, $filename);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function packagesFor(\App\Models\Reseller $reseller)
    {
        return SellingPackage::query()
            ->where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->with('basePackage')
            ->orderBy('price')
            ->get()
            ->map(function (SellingPackage $package) use ($reseller) {
                $prices = $this->pricesFor($reseller, $package);

                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'duration' => $package->getDurationText(),
                    'regular_price' => $prices['regular_price'],
                    'buy_price' => $prices['buy_price'],
                    'profit' => round($prices['regular_price'] - $prices['buy_price'], 2),
                ];
            });
    }

    /**
     * @return array{regular_price: float, buy_price: float}
     */
    private function pricesFor(\App\Models\Reseller $reseller, SellingPackage $package): array
    {
        $pivot = DB::table('reseller_selling_packages')
            ->where('reseller_id', $reseller->id)
            ->where('selling_package_id', $package->id)
            ->first();

        $regular = $pivot?->regular_price !== null ? (float) $pivot->regular_price : (float) ($package->price ?? 0);
        $buy = $pivot?->buy_price !== null
            ? (float) $pivot->buy_price
            : $this->resellerService->getResellerCost($reseller, $package);

        return ['regular_price' => round($regular, 2), 'buy_price' => round($buy, 2)];
    }

    private function nextUsername(\App\Models\Reseller $reseller): string
    {
        $usernames = Client::where('admin_id', $reseller->admin_id)
            ->where('username', 'like', 'huser%')
            ->pluck('username');

        $max = 0;
        foreach ($usernames as $username) {
            if (preg_match('/^huser(\d+)$/i', $username, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'huser'.($max + 1);
    }

    /**
     * @param  array<int>  $branchIds
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function zones(\App\Models\Reseller $reseller, array $branchIds)
    {
        $zones = AccessPoint::query()
            ->where('admin_id', $reseller->admin_id)
            ->where(function ($q) use ($reseller, $branchIds) {
                $q->whereIn('reseller_id', $branchIds)->orWhereNull('reseller_id');
            })
            ->whereNotNull('zone')
            ->distinct()
            ->orderBy('zone')
            ->pluck('zone');

        return $zones->isEmpty() ? collect(['zone1', 'zone2', 'zone3']) : $zones;
    }

    private function bindToRouter(Client $client, SellingPackage $sellingPackage, $basePackage, array $data): void
    {
        if (! $client->router_id || ! $basePackage) {
            return;
        }

        $router = Router::find($client->router_id);
        if (! $router) {
            return;
        }

        try {
            $this->mikrotikService->connect($router);

            if ($this->mikrotikService->isConnected()) {
                $this->mikrotikService->addHotspotUser(
                    $client->username,
                    $data['password'],
                    $basePackage->user_profile ?? 'default',
                    $data['hotspot_server'] ?: $router->hotspot_server ?: ''
                );
                $this->mikrotikService->disconnect($router->ip_address);
                $client->update(['mikrotik_bound' => true, 'is_active' => true]);
                $router->increment('total_registered_users');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
