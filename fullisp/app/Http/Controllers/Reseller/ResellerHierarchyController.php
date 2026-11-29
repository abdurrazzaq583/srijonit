<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\ClientInvoice;
use App\Models\Reseller;
use App\Models\SellingPackage;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 3-tier hierarchy: Admin -> Reseller -> Sub-Reseller.
 *
 * A reseller sees itself plus everyone below it, can directly control only its
 * own children, and can assign per-package Regular / Buy prices to them.
 */
class ResellerHierarchyController extends Controller
{
    public function __construct(private ResellerService $resellerService) {}

    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $branch = $reseller->branch();
        $branchIds = collect($branch)->pluck('id')->all();

        $roleFilter = $request->input('tier', 'all');
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('search'));

        $accounts = collect($branch)
            ->filter(function (Reseller $account) use ($reseller, $roleFilter, $statusFilter, $search) {
                if ($roleFilter === 'self' && $account->id !== $reseller->id) {
                    return false;
                }
                if ($roleFilter === 'sub' && ! $account->isSubReseller()) {
                    return false;
                }
                if ($statusFilter === 'active' && ! $account->status) {
                    return false;
                }
                if ($statusFilter === 'inactive' && $account->status) {
                    return false;
                }
                if ($search !== '') {
                    $haystack = Str::lower(implode(' ', [
                        $account->id,
                        $account->full_name,
                        $account->username,
                        $account->phone,
                        $account->email,
                        $account->tierLabel(),
                    ]));

                    return str_contains($haystack, Str::lower($search));
                }

                return true;
            })
            ->values();

        $sales = $this->salesByReseller($branchIds);
        $pricing = $this->pricingByReseller($branchIds);

        $accounts = $accounts->map(function (Reseller $account) use ($sales, $pricing, $reseller) {
            $row = $sales[$account->id] ?? ['users' => 0, 'bill' => 0.0, 'cost' => 0.0];

            $account->setAttribute('users_sold', $row['users']);
            $account->setAttribute('sales_bill', round($row['bill'], 2));
            $account->setAttribute('buy_cost', round($row['cost'], 2));
            $account->setAttribute('net_profit', round($row['bill'] - $row['cost'], 2));
            $account->setAttribute('can_control', (int) $account->parent_id === (int) $reseller->id);
            $account->setAttribute('pricing', $pricing[$account->id] ?? []);

            return $account;
        });

        $packages = $this->assignablePackages($reseller);

        $pendingApprovals = $reseller->approvals()
            ->where('status', 'pending')
            ->count();

        return view('reseller.hierarchy.index', [
            'reseller' => $reseller,
            'accounts' => $accounts,
            'packages' => $packages,
            'pendingApprovals' => $pendingApprovals,
            'subResellerCount' => $reseller->children()->count(),
        ]);
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'unique:resellers,username', 'alpha_dash'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:resellers,email'],
            'password' => ['required', 'string', 'min:6'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'boolean'],
            'packages' => ['nullable', 'array'],
            'packages.*.id' => ['required', 'integer', 'exists:selling_packages,id'],
            'packages.*.active' => ['nullable', 'boolean'],
            'packages.*.regular_price' => ['nullable', 'numeric', 'min:0'],
            'packages.*.buy_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $packages = $this->normalisePackages($reseller, $data['packages'] ?? []);

        if (isset($packages['error'])) {
            return back()->with('error', $packages['error'])->withInput();
        }

        $email = $data['email'] ?? $this->uniqueEmail($data['username']);
        $active = $request->boolean('status');

        $account = DB::transaction(function () use ($reseller, $data, $email, $packages, $active) {
            $account = Reseller::create([
                'admin_id' => $reseller->admin_id,
                'parent_id' => $reseller->id,
                'username' => $data['username'],
                'email' => $email,
                'password' => $data['password'],
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'status' => $active,
                'permissions' => $reseller->permissions ?? null,
            ]);

            $this->syncPackagePricing($account, $packages['rows']);

            return $account;
        });

        $opening = (float) ($data['balance'] ?? 0);
        if ($opening > 0) {
            $this->resellerService->creditBalance(
                $account,
                $opening,
                'RS-OPEN-'.strtoupper(Str::random(8)),
                'manual',
                (int) $reseller->id
            );
        }

        return redirect()->route('reseller.hierarchy.index')
            ->with('success', 'Sub-Reseller "'.$account->full_name.'" created with package pricing.');
    }

    public function update(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $account = $this->controllableAccount($reseller, (int) $id);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:resellers,email,'.$account->id],
            'password' => ['nullable', 'string', 'min:6'],
            'status' => ['nullable', 'boolean'],
            'packages' => ['nullable', 'array'],
            'packages.*.id' => ['required', 'integer', 'exists:selling_packages,id'],
            'packages.*.active' => ['nullable', 'boolean'],
            'packages.*.regular_price' => ['nullable', 'numeric', 'min:0'],
            'packages.*.buy_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $packages = $this->normalisePackages($reseller, $data['packages'] ?? []);

        if (isset($packages['error'])) {
            return back()->with('error', $packages['error'])->withInput();
        }

        $account->fill([
            'full_name' => $data['full_name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? $account->email,
            'status' => $request->boolean('status'),
        ]);

        if (! empty($data['password'])) {
            $account->password = $data['password'];
        }

        $account->save();

        $this->syncPackagePricing($account, $packages['rows']);

        return redirect()->route('reseller.hierarchy.index')
            ->with('success', 'Sub-Reseller "'.$account->full_name.'" updated.');
    }

    public function toggle($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $account = $this->controllableAccount($reseller, (int) $id);

        $account->update(['status' => ! $account->status]);

        return back()->with(
            'success',
            $account->full_name.' is now '.($account->status ? 'active' : 'locked').'.'
        );
    }

    public function transfer(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $account = $this->controllableAccount($reseller, (int) $id);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->resellerService->transferBalance(
                $reseller->fresh(),
                $account,
                (float) $data['amount'],
                (int) $reseller->id,
                $data['note'] ?? null
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '৳'.number_format((float) $data['amount'], 2).' transferred to '.$account->full_name.'.');
    }

    public function export(Request $request): StreamedResponse
    {
        $reseller = Auth::guard('reseller')->user();
        $branch = $reseller->branch();
        $sales = $this->salesByReseller(collect($branch)->pluck('id')->all());

        $filename = 'reseller-hierarchy-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($branch, $sales) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Account', 'Username', 'Phone', 'Tier', 'Parent', 'Regular Balance', 'Users Sold', 'Total Bill', 'Buy Cost', 'Net Profit', 'Status']);

            foreach ($branch as $account) {
                $row = $sales[$account->id] ?? ['users' => 0, 'bill' => 0.0, 'cost' => 0.0];
                fputcsv($out, [
                    $account->id,
                    $account->full_name,
                    $account->username,
                    $account->phone,
                    $account->tierLabel(),
                    $account->parent?->full_name ?? '—',
                    number_format((float) $account->balance, 2, '.', ''),
                    $row['users'],
                    number_format($row['bill'], 2, '.', ''),
                    number_format($row['cost'], 2, '.', ''),
                    number_format($row['bill'] - $row['cost'], 2, '.', ''),
                    $account->status ? 'Active' : 'Inactive',
                ]);
            }

            fclose($out);
        }, $filename);
    }

    private function controllableAccount(Reseller $reseller, int $id): Reseller
    {
        $account = $reseller->children()->findOrFail($id);

        return $account;
    }

    /**
     * @param  array<int>  $resellerIds
     * @return array<int, array{users: int, bill: float, cost: float}>
     */
    private function salesByReseller(array $resellerIds): array
    {
        return ClientInvoice::query()
            ->whereIn('reseller_id', $resellerIds)
            ->selectRaw('reseller_id, COUNT(*) as users, COALESCE(SUM(amount), 0) as bill, COALESCE(SUM(cost_amount), 0) as cost')
            ->groupBy('reseller_id')
            ->get()
            ->keyBy('reseller_id')
            ->map(fn ($row) => [
                'users' => (int) $row->users,
                'bill' => (float) $row->bill,
                'cost' => (float) $row->cost,
            ])
            ->all();
    }

    /**
     * Per-reseller package overrides, keyed by reseller id then package id.
     *
     * @param  array<int>  $resellerIds
     * @return array<int, array<int, array{regular_price: float, buy_price: float, is_active: bool}>>
     */
    private function pricingByReseller(array $resellerIds): array
    {
        return DB::table('reseller_selling_packages')
            ->whereIn('reseller_id', $resellerIds)
            ->get()
            ->groupBy('reseller_id')
            ->map(fn ($rows) => $rows->keyBy('selling_package_id')->map(fn ($row) => [
                'regular_price' => (float) ($row->regular_price ?? 0),
                'buy_price' => (float) ($row->buy_price ?? 0),
                'is_active' => (bool) $row->is_active,
            ])->all())
            ->all();
    }

    /**
     * Selling packages this reseller is allowed to hand down to its children.
     */
    private function assignablePackages(Reseller $reseller)
    {
        $overrides = DB::table('reseller_selling_packages')
            ->where('reseller_id', $reseller->id)
            ->get()
            ->keyBy('selling_package_id');

        return SellingPackage::query()
            ->where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->with('basePackage')
            ->orderBy('name')
            ->get()
            ->map(function (SellingPackage $package) use ($reseller, $overrides) {
                $override = $overrides[$package->id] ?? null;
                $regular = $override?->regular_price !== null
                    ? (float) $override->regular_price
                    : (float) ($package->price ?? 0);
                $buy = $override?->buy_price !== null
                    ? (float) $override->buy_price
                    : $reseller->packagePrices($package)['buy_price'];

                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => round($regular, 2),
                    'buy_price' => round($buy, 2),
                    'duration' => $package->getDurationText(),
                ];
            });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{rows: array<int, array<string, mixed>>}|array{error: string}
     */
    private function normalisePackages(Reseller $reseller, array $rows): array
    {
        if (empty($rows)) {
            return ['rows' => []];
        }

        $assignable = $this->assignablePackages($reseller);
        $allowedIds = $assignable->pluck('id')->all();
        $allowedParent = $assignable->keyBy('id');
        $normalised = [];

        foreach ($rows as $row) {
            $packageId = (int) ($row['id'] ?? 0);
            $active = (bool) ($row['active'] ?? false);

            if (! $active) {
                continue;
            }

            if (! in_array($packageId, $allowedIds, true)) {
                return ['error' => 'You cannot assign a package that is not available to your own account.'];
            }

            $parentPrices = $allowedParent[$packageId];
            $regular = isset($row['regular_price']) && $row['regular_price'] !== ''
                ? (float) $row['regular_price']
                : (float) $parentPrices['price'];
            $buy = isset($row['buy_price']) && $row['buy_price'] !== ''
                ? (float) $row['buy_price']
                : (float) $parentPrices['buy_price'];

            if ($buy < (float) $parentPrices['buy_price']) {
                return ['error' => 'Buy price for "'.$parentPrices['name'].'" cannot be lower than your own cost (৳'.number_format((float) $parentPrices['buy_price'], 2).').'];
            }

            if ($regular < $buy) {
                return ['error' => 'Regular price for "'.$parentPrices['name'].'" cannot be lower than the buy price.'];
            }

            $normalised[] = [
                'id' => $packageId,
                'regular_price' => round($regular, 2),
                'buy_price' => round($buy, 2),
                'is_active' => true,
            ];
        }

        return ['rows' => $normalised];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncPackagePricing(Reseller $account, array $rows): void
    {
        $sync = [];

        foreach ($rows as $row) {
            $sync[$row['id']] = [
                'regular_price' => $row['regular_price'],
                'buy_price' => $row['buy_price'],
                'is_active' => $row['is_active'],
            ];
        }

        $account->sellingPackages()->sync($sync);
    }

    private function uniqueEmail(string $username): string
    {
        $base = Str::slug($username, '.').'@subreseller.local';
        $email = $base;
        $i = 1;

        while (Reseller::where('email', $email)->exists()) {
            $email = Str::slug($username, '.').$i.'@subreseller.local';
            $i++;
        }

        return $email;
    }
}
