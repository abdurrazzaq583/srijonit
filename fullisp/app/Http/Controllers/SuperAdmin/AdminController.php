<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SaBalance;
use App\Services\SaasService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Admin::query()->withoutGlobalScopes()->with('saInvoices');

        if ($request->filled('status')) {
            $status = $request->status;

            $query->when($status === 'pending', fn ($q) => $q->where('approved', false))
                ->when($status === 'suspended', fn ($q) => $q->where('approved', true)->where('status', false))
                ->when($status === 'active', fn ($q) => $q->where('approved', true)->where('status', true));
        }

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('username', 'like', "%{$request->q}%")
                    ->orWhere('full_name', 'like', "%{$request->q}%")
                    ->orWhere('phone', 'like', "%{$request->q}%")
                    ->orWhere('isp_id', $request->q);
            });
        }

        $admins = $query->orderBy('isp_id')->paginate(15)->withQueryString();

        $saas = app(SaasService::class);

        return view('sa.admins.index', compact('admins', 'saas'));
    }

    public function create()
    {
        $saas = app(SaasService::class);

        return view('sa.admins.form', [
            'admin' => null,
            'saas' => $saas,
            'nextIspId' => $saas->nextIspId(),
            'modules' => config('saas.modules', []),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|unique:admins,username',
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
            'user_limit' => 'required|integer|min:1',
            'monthly_fee' => 'required|numeric|min:0',
            'billing_start_date' => 'required|date',
        ]);

        $admin = Admin::create([
            'isp_id' => app(SaasService::class)->nextIspId(),
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => 'admin',
            'status' => true,
            'approved' => true,
            'approved_by' => auth('superadmin')->id(),
            'user_limit' => $request->user_limit,
            'monthly_fee' => $request->monthly_fee,
            'billing_start_date' => $request->billing_start_date,
        ]);

        app(SaasService::class)->ensureCurrentInvoice($admin);

        return redirect()->route('sa.admins.edit', $admin->id)
            ->with('success', 'ISP admin created. ID: '.$admin->isp_id);
    }

    public function edit(int $id)
    {
        $admin = Admin::query()->withoutGlobalScopes()->with('saInvoices')->findOrFail($id);
        $modules = config('saas.modules', []);

        return view('sa.admins.form', compact('admin', 'modules'));
    }

    public function update(Request $request, int $id)
    {
        $admin = Admin::query()->withoutGlobalScopes()->findOrFail($id);

        $request->validate([
            'username' => 'required|string|unique:admins,username,'.$admin->id,
            'email' => 'required|email|unique:admins,email,'.$admin->id,
            'password' => 'nullable|string|min:6',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
            'user_limit' => 'required|integer|min:1',
            'monthly_fee' => 'required|numeric|min:0',
            'billing_start_date' => 'required|date',
        ]);

        $admin->update([
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password ?: $admin->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'address' => $request->address,
            'user_limit' => $request->user_limit,
            'monthly_fee' => $request->monthly_fee,
            'billing_start_date' => $request->billing_start_date,
        ]);

        app(SaasService::class)->ensureCurrentInvoice($admin);

        return back()->with('success', 'ISP admin updated.');
    }

    public function approve(int $id)
    {
        $admin = Admin::query()->withoutGlobalScopes()->findOrFail($id);

        $admin->update([
            'approved' => true,
            'approved_by' => auth('superadmin')->id(),
            'status' => true,
            'billing_start_date' => $admin->billing_start_date ?: now()->toDateString(),
        ]);

        app(SaasService::class)->ensureCurrentInvoice($admin);

        return back()->with('success', "ISP admin approved. Billing started from {$admin->billing_start_date}.");
    }

    public function toggleStatus(int $id)
    {
        $admin = Admin::query()->withoutGlobalScopes()->findOrFail($id);

        $admin->update(['status' => ! $admin->status]);

        return back()->with('success', $admin->status ? 'ISP admin enabled.' : 'ISP admin suspended.');
    }

    public function permissions(Request $request, int $id)
    {
        $request->validate([
            'modules' => 'array',
            'modules.*' => 'string',
            'services' => 'array',
            'services.*' => 'string',
            'connection_mode' => 'nullable|in:api,radius',
            'hotspot_mode' => 'nullable|in:api,radius',
            'pppoe_mode' => 'nullable|in:api,radius',
            'static_mode' => 'nullable|in:api,radius',
        ]);

        $admin = Admin::query()->withoutGlobalScopes()->findOrFail($id);

        $allowed = array_keys(config('saas.modules', []));
        $granted = array_values(array_intersect($allowed, $request->input('modules', [])));

        $allowedServices = array_keys(config('saas.services', []));
        $services = array_values(array_intersect($allowedServices, $request->input('services', [])));

        $permissions = is_array($admin->permissions) ? $admin->permissions : [];
        $permissions['modules'] = $granted;
        $permissions['services'] = $services;

        // Per-service connection modes, falling back to the legacy unified mode.
        $legacy = $this->modeOrDefault($request->input('connection_mode'), null) ?? $admin->grantedConnectionMode() ?? 'radius';
        $permissions['hotspot_mode'] = $this->modeOrDefault($request->input('hotspot_mode'), $admin->grantedHotspotMode());
        $permissions['pppoe_mode'] = $this->modeOrDefault($request->input('pppoe_mode'), $admin->grantedPppoeMode());
        $permissions['static_mode'] = $this->modeOrDefault($request->input('static_mode'), $admin->grantedStaticMode());

        // Keep the legacy unified mode aligned with Hotspot so anything that
        // still reads it behaves sensibly.
        $permissions['connection_mode'] = $permissions['hotspot_mode'] ?? $legacy;

        $admin->update(['permissions' => $permissions]);

        return back()->with('success', 'Permissions, services and connection mode updated.');
    }

    private function modeOrDefault($value, ?string $default): ?string
    {
        return is_string($value) && in_array($value, ['api', 'radius'], true)
            ? $value
            : $default;
    }

    public function invoices(int $id)
    {
        $admin = Admin::query()->withoutGlobalScopes()->with('saInvoices')->findOrFail($id);
        $invoices = $admin->saInvoices()->orderByDesc('period_start')->get();
        $balances = SaBalance::where('admin_id', $admin->id)->orderByDesc('id')->limit(50)->get();

        return view('sa.admins.invoices', compact('admin', 'invoices', 'balances'));
    }
}
