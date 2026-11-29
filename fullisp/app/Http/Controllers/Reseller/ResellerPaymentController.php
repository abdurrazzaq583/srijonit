<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Models\Transaction;
use App\Services\MikroTikService;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResellerPaymentController extends Controller
{
    public function __construct(
        private MikroTikService $mikrotikService,
        private ResellerService $resellerService
    ) {}

    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $query = Transaction::where('reseller_id', $reseller->id)
            ->with(['client', 'package']);

        if ($request->search) {
            $query->whereHas('client', function ($q) use ($request) {
                $q->where('username', 'like', '%'.$request->search.'%')
                    ->orWhere('client_id', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        $transactions = $query->latest()->paginate(20);

        return view('reseller.payments.index', compact('transactions', 'reseller'));
    }

    public function rechargeForm()
    {
        $reseller = Auth::guard('reseller')->user();
        $clients = $reseller->clients()->orderBy('username')->get();
        $packages = SellingPackage::where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->with('basePackage')
            ->get();

        return view('reseller.payments.recharge', compact('reseller', 'clients', 'packages'));
    }

    public function recharge(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'selling_package_id' => 'required|exists:selling_packages,id',
        ]);

        $client = $reseller->clients()->find($request->client_id);
        if (! $client) {
            return back()->with('error', 'Client not found');
        }

        $sellingPackage = SellingPackage::with('basePackage')->find($request->selling_package_id);
        if (! $sellingPackage || $sellingPackage->admin_id !== $reseller->admin_id) {
            return back()->with('error', 'Invalid package');
        }

        $cost = $this->resellerService->getResellerCost($reseller, $sellingPackage);

        if ((float) $reseller->balance < $cost) {
            return back()->with('error', 'Insufficient balance. Required: ৳'.number_format($cost, 2));
        }

        $basePackage = $sellingPackage->basePackage;
        $expireAt = now()->addMinutes($sellingPackage->duration_value ?? 1440);

        DB::transaction(function () use ($reseller, $client, $sellingPackage, $basePackage, $cost, $expireAt) {
            $client->update([
                'selling_package_id' => $sellingPackage->id,
                'package_id' => $basePackage?->id,
                'expire_at' => $expireAt,
                'status' => 'active',
                'is_active' => true,
                'speed_profile' => $basePackage?->user_profile,
            ]);

            if ($client->router_id) {
                $router = Router::find($client->router_id);
                if ($router && $router->status === 'online') {
                    $this->mikrotikService->connect($router);
                    if ($this->mikrotikService->isConnected()) {
                        $this->mikrotikService->addHotspotUser(
                            $client->username,
                            $client->password,
                            $basePackage?->user_profile ?? 'default',
                            $client->hotspot_server ?? $router->hotspot_server ?? ''
                        );
                        $this->mikrotikService->disconnect($router->ip_address);
                    }
                }
            }

            $this->resellerService->debitBalance(
                $reseller,
                $cost,
                'RECHARGE-'.$client->client_id,
                'auto',
                'Client recharge: '.$client->username
            );

            Transaction::create([
                'admin_id' => $reseller->admin_id,
                'reseller_id' => $reseller->id,
                'client_id' => $client->id,
                'type' => 'recharge',
                'method' => 'manual',
                'amount' => (float) $sellingPackage->price,
                'fee' => 0,
                'net_amount' => (float) $sellingPackage->price,
                'selling_package_id' => $sellingPackage->id,
                'commission_amount' => $cost,
                'status' => 'completed',
                'notes' => 'Reseller recharge',
            ]);
        });

        return redirect()->route('reseller.clients.show', $client->id)
            ->with('success', 'Client recharged successfully');
    }
}
