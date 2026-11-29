<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotspotServer;
use App\Models\Reseller;
use App\Models\ResellerCommission;
use App\Models\ResellerRouterMapping;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerController extends Controller
{
    public function __construct(
        private ResellerService $resellerService
    ) {}

    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $query = Reseller::where('admin_id', $admin->id);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('username', 'like', '%'.$request->search.'%')
                    ->orWhere('full_name', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('status', $request->boolean('status'));
        }

        $resellers = $query->withCount('clients')->orderByDesc('id')->paginate(20);

        return view('admin.resellers.index', compact('resellers', 'admin'));
    }

    public function create()
    {
        $admin = Auth::guard('admin')->user();

        $sellingPackages = SellingPackage::where('admin_id', $admin->id)
            ->where('status', true)
            ->with('basePackage')
            ->get();

        $servers = HotspotServer::where('admin_id', $admin->id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        $routers = Router::where('admin_id', $admin->id)
            ->where('status', true)
            ->orderBy('name')
            ->with(['sellingPackages', 'hotspotServers'])
            ->get();

        $parentResellers = Reseller::where('admin_id', $admin->id)->orderBy('full_name')->get();

        return view('admin.resellers.create', compact('admin', 'sellingPackages', 'servers', 'routers', 'parentResellers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|min:3|unique:resellers,username',
            'email' => 'required|email|unique:resellers,email',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'parent_id' => 'nullable|integer|exists:resellers,id',
            'id_prefix' => 'nullable|string|max:50',
            'id_infix' => 'nullable|string|max:50',
            'id_postfix' => 'nullable|string|max:50',
            'id_padding' => 'nullable|integer|min:1|max:12',
        ]);

        $admin = Auth::guard('admin')->user();

        if ($request->parent_id && ! Reseller::where('admin_id', $admin->id)->whereKey($request->parent_id)->exists()) {
            return back()->withErrors(['parent_id' => 'Invalid parent reseller'])->withInput();
        }

        $reseller = Reseller::create([
            'admin_id' => $admin->id,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'credit_limit' => (float) ($request->credit_limit ?? 0),
            'parent_id' => $request->parent_id,
            'id_prefix' => $request->id_prefix,
            'id_infix' => $request->id_infix,
            'id_postfix' => $request->id_postfix,
            'id_padding' => (int) ($request->id_padding ?? 4),
            'prorate_days' => $request->boolean('prorate_days'),
            'status' => true,
            'permissions' => [
                'modules' => $request->modules ?? [],
                'actions' => $request->actions ?? [],
            ],
        ]);

        if ($request->has('mappings')) {
            foreach ($request->mappings as $mapping) {
                ResellerRouterMapping::create([
                    'reseller_id' => $reseller->id,
                    'router_id' => $mapping['router_id'],
                    'hotspot_server_id' => $mapping['hotspot_server_id'],
                ]);
            }
        }

        $this->syncSellingPackages($reseller, $admin->id, $request->selling_packages);

        $this->saveCommissions($reseller, $admin->id, $request->commissions);

        return redirect()->route('admin.resellers.index')
            ->with('success', 'Reseller created successfully');
    }

    public function show($id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $clients = $reseller->clients()->with(['package', 'router'])->latest()->limit(20)->get();
        $transactions = $reseller->balances()->latest()->limit(20)->get();
        $clientCount = $reseller->clients()->count();

        return view('admin.resellers.show', compact('reseller', 'clients', 'transactions', 'clientCount'));
    }

    public function edit($id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $sellingPackages = SellingPackage::where('admin_id', $admin->id)
            ->where('status', true)
            ->with('basePackage')
            ->get();

        $servers = HotspotServer::where('admin_id', $admin->id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        $routers = Router::where('admin_id', $admin->id)
            ->where('status', true)
            ->orderBy('name')
            ->with(['sellingPackages', 'hotspotServers'])
            ->get();

        $assignedPackageIds = $reseller->sellingPackages->pluck('id')->all();

        $rules = ResellerCommission::where('reseller_id', $reseller->id)
            ->with('sellingPackage.basePackage')
            ->get()
            ->keyBy('selling_package_id');

        $parentResellers = Reseller::where('admin_id', $admin->id)
            ->whereKeyNot($reseller->id)
            ->orderBy('full_name')
            ->get();

        return view('admin.resellers.edit', compact('admin', 'reseller', 'sellingPackages', 'servers', 'routers', 'assignedPackageIds', 'rules', 'parentResellers'));
    }

    public function update(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'email' => 'required|email|unique:resellers,email,'.$reseller->id,
            'password' => 'nullable|string|min:6',
            'credit_limit' => 'nullable|numeric|min:0',
            'parent_id' => 'nullable|integer|exists:resellers,id',
            'id_prefix' => 'nullable|string|max:50',
            'id_infix' => 'nullable|string|max:50',
            'id_postfix' => 'nullable|string|max:50',
            'id_padding' => 'nullable|integer|min:1|max:12',
            'id_next' => 'nullable|integer|min:1',
        ]);

        if ($request->parent_id) {
            $validParent = Reseller::where('admin_id', $admin->id)
                ->whereKeyNot($reseller->id)
                ->whereKey($request->parent_id)
                ->exists();

            if (! $validParent) {
                return back()->withErrors(['parent_id' => 'Invalid parent reseller'])->withInput();
            }

            if (in_array((int) $request->parent_id, array_map(fn ($r) => $r->id, $reseller->descendants()), true)) {
                return back()->withErrors(['parent_id' => 'Cannot set a descendant as parent (circular hierarchy).'])->withInput();
            }
        }

        $data = $request->only(['full_name', 'phone', 'email']);
        if ($request->password) {
            $data['password'] = $request->password;
        }
        $data['credit_limit'] = (float) ($request->credit_limit ?? 0);
        $data['parent_id'] = $request->parent_id;
        $data['id_prefix'] = $request->id_prefix;
        $data['id_infix'] = $request->id_infix;
        $data['id_postfix'] = $request->id_postfix;
        $data['id_padding'] = (int) ($request->id_padding ?? 4);
        $data['prorate_days'] = $request->boolean('prorate_days');
        if ($request->filled('id_next')) {
            $data['id_next'] = (int) $request->id_next;
        }
        $data['permissions'] = [
            'modules' => $request->modules ?? [],
            'actions' => $request->actions ?? [],
        ];

        $reseller->update($data);

        if ($request->has('mappings')) {
            ResellerRouterMapping::where('reseller_id', $reseller->id)->delete();
            foreach ($request->mappings as $mapping) {
                ResellerRouterMapping::create([
                    'reseller_id' => $reseller->id,
                    'router_id' => $mapping['router_id'],
                    'hotspot_server_id' => $mapping['hotspot_server_id'],
                ]);
            }
        }

        $this->syncSellingPackages($reseller, $admin->id, $request->selling_packages);

        $this->saveCommissions($reseller, $admin->id, $request->commissions);

        return redirect()->route('admin.resellers.show', $reseller->id)
            ->with('success', 'Reseller updated successfully');
    }

    protected function syncSellingPackages(Reseller $reseller, int $adminId, $packageIds): void
    {
        $packageIds = $packageIds ?? [];

        $validIds = SellingPackage::where('admin_id', $adminId)
            ->whereIn('id', (array) $packageIds)
            ->pluck('id')
            ->all();

        $reseller->sellingPackages()->sync($validIds);
    }

    protected function saveCommissions(Reseller $reseller, int $adminId, $commissions): void
    {
        if (empty($commissions) || ! is_array($commissions)) {
            return;
        }

        foreach ($commissions as $packageId => $rule) {
            $sellingPackage = SellingPackage::where('admin_id', $adminId)->find($packageId);
            if (! $sellingPackage) {
                continue;
            }

            $mode = $rule['commission_mode'] ?? 'percentage';
            $adminShare = (float) ($rule['admin_share'] ?? 0);
            $packagePrice = (float) ($sellingPackage->price ?? 0);

            $resellerShare = $mode === 'percentage'
                ? 100 - $adminShare
                : max(0, $packagePrice - $adminShare);

            $this->resellerService->setCommission(
                $reseller,
                $adminId,
                (int) $packageId,
                $mode,
                $adminShare,
                $resellerShare
            );
        }
    }

    public function toggleStatus($id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $reseller->update(['status' => ! $reseller->status]);

        return back()->with('success', 'Reseller status updated');
    }

    public function addBalance(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        $reference = 'RS-BAL-'.strtoupper(uniqid());

        $this->resellerService->creditBalance(
            $reseller,
            (float) $request->amount,
            $reference,
            'manual',
            $admin->id
        );

        return back()->with('success', 'Balance added: ৳'.number_format($request->amount, 2));
    }

    public function deductBalance(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        if ((float) $reseller->balance < (float) $request->amount) {
            return back()->with('error', 'Insufficient balance');
        }

        $reference = 'RS-DED-'.strtoupper(uniqid());

        $this->resellerService->debitBalance(
            $reseller,
            (float) $request->amount,
            $reference,
            'manual',
            $request->notes ?: 'Manual deduction by admin',
            $admin->id
        );

        return back()->with('success', 'Balance deducted: ৳'.number_format($request->amount, 2));
    }

    public function commissions($id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $sellingPackages = SellingPackage::where('admin_id', $admin->id)
            ->where('status', true)
            ->with('basePackage')
            ->get();

        $rules = ResellerCommission::where('reseller_id', $reseller->id)
            ->with('sellingPackage.basePackage')
            ->get()
            ->keyBy('selling_package_id');

        return view('admin.resellers.commissions', compact('reseller', 'sellingPackages', 'rules'));
    }

    public function updateCommission(Request $request, $id, $packageId)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'commission_mode' => 'required|in:percentage,fixed',
            'admin_share' => 'required|numeric|min:0',
        ]);

        $sellingPackage = SellingPackage::where('admin_id', $admin->id)->findOrFail($packageId);
        $packagePrice = (float) ($sellingPackage->price ?? 0);

        $adminShare = (float) $request->admin_share;
        $resellerShare = $request->commission_mode === 'percentage'
            ? 100 - $adminShare
            : $packagePrice - $adminShare;

        $this->resellerService->setCommission(
            $reseller,
            $admin->id,
            $packageId,
            $request->commission_mode,
            $adminShare,
            max(0, $resellerShare)
        );

        return back()->with('success', 'Commission updated');
    }

    public function impersonate(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $reseller = Reseller::where('admin_id', $admin->id)->findOrFail($id);

        if (! $reseller->status) {
            return back()->with('error', 'Reseller is disabled.');
        }

        $request->session()->put('impersonator_admin_id', $admin->id);

        Auth::guard('admin')->logout();
        Auth::guard('reseller')->login($reseller);
        $request->session()->regenerate();

        return redirect()->route('reseller.dashboard')->with('success', 'You are now viewing as '.$reseller->full_name);
    }
}
