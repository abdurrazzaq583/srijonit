<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Services\ClientDisconnectService;
use App\Services\MikroTikService;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerClientController extends Controller
{
    public function __construct(
        private MikroTikService $mikrotikService,
        private ResellerService $resellerService,
        private ClientDisconnectService $disconnect
    ) {}

    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $query = $reseller->clients()->with(['package', 'router']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('username', 'like', '%'.$request->search.'%')
                    ->orWhere('full_name', 'like', '%'.$request->search.'%')
                    ->orWhere('client_id', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $clients = $query->latest()->paginate(20);

        return view('reseller.clients.index', compact('clients', 'reseller'));
    }

    public function create()
    {
        $reseller = Auth::guard('reseller')->user();

        $sellingPackages = SellingPackage::where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->with('basePackage')
            ->get();

        $routers = Router::where('admin_id', $reseller->admin_id)
            ->where('status', 'online')
            ->when($reseller->allowedRouterIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->get();

        return view('reseller.clients.create', compact('reseller', 'sellingPackages', 'routers'));
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'username' => 'required|string|unique:clients,username',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'selling_package_id' => 'required|exists:selling_packages,id',
            'router_id' => 'nullable|exists:routers,id',
            'hotspot_server' => 'nullable|string',
        ]);

        $sellingPackage = SellingPackage::with('basePackage')->find($request->selling_package_id);

        if (! $sellingPackage || $sellingPackage->admin_id !== $reseller->admin_id) {
            return back()->with('error', 'Invalid package')->withInput();
        }

        $allowedPackages = $reseller->allowedSellingPackageIds();
        if ($allowedPackages !== null && ! in_array((int) $sellingPackage->id, $allowedPackages, true)) {
            return back()->with('error', 'This package is not assigned to you.')->withInput();
        }

        if ($request->router_id) {
            $allowedRouters = $reseller->allowedRouterIds();
            if ($allowedRouters !== null && ! in_array((int) $request->router_id, $allowedRouters, true)) {
                return back()->with('error', 'This router is not assigned to you.')->withInput();
            }
        }

        $cost = $this->resellerService->getResellerCost($reseller, $sellingPackage);

        if (! $reseller->hasCredit($cost, true)) {
            return back()->with('error', 'Insufficient balance. Required: ৳'.number_format($cost, 2).', Available: ৳'.number_format($reseller->balance, 2))->withInput();
        }

        $basePackage = $sellingPackage->basePackage;
        $expireAt = now()->addMinutes($sellingPackage->duration_value ?? 1440);

        $clientId = $reseller->usesIdPattern()
            ? $reseller->generateClientId()
            : 'USR-'.strtoupper(\Illuminate\Support\Str::random(8));

        $client = Client::create([
            'admin_id' => $reseller->admin_id,
            'reseller_id' => $reseller->id,
            'client_id' => $clientId,
            'username' => $request->username,
            'password' => $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'selling_package_id' => $sellingPackage->id,
            'package_id' => $basePackage?->id,
            'router_id' => $request->router_id,
            'hotspot_server' => $request->hotspot_server,
            // Enum on clients.registered_by only accepts admin/self/voucher/self_registration.
            'registered_by' => 'admin',
            'expire_at' => $expireAt,
            'status' => 'active',
            'speed_profile' => $basePackage?->user_profile,
        ]);

        if ($request->router_id && $basePackage) {
            $router = Router::find($request->router_id);
            if ($router) {
                $this->mikrotikService->connect($router);
                if ($this->mikrotikService->isConnected()) {
                    $this->mikrotikService->addHotspotUser(
                        $client->username,
                        $request->password,
                        $basePackage->user_profile ?? 'default',
                        $request->hotspot_server ?: $router->hotspot_server ?: ''
                    );
                    $this->mikrotikService->disconnect($router->ip_address);
                    $client->update(['mikrotik_bound' => true, 'is_active' => true]);
                    $router->increment('total_registered_users');
                }
            }
        }

        $this->resellerService->onClientActivated($client);

        return redirect()->route('reseller.clients.show', $client->id)
            ->with('success', 'Client created successfully');
    }

    public function show($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->with(['package', 'router', 'sellingPackage'])->findOrFail($id);
        $transactions = $client->transactions()->latest()->limit(20)->get();

        return view('reseller.clients.show', compact('client', 'transactions', 'reseller'));
    }

    public function edit($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->with('router')->findOrFail($id);

        $routers = Router::where('admin_id', $reseller->admin_id)
            ->when($reseller->allowedRouterIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->get();

        return view('reseller.clients.edit', compact('client', 'reseller', 'routers'));
    }

    public function update(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->findOrFail($id);

        $request->validate([
            'username' => 'required|string|unique:clients,username,'.$client->id,
            'password' => 'nullable|string|min:6',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'router_id' => 'nullable|exists:routers,id',
            'hotspot_server' => 'nullable|string',
        ]);

        if ($request->router_id) {
            $allowedRouters = $reseller->allowedRouterIds();
            if ($allowedRouters !== null && ! in_array((int) $request->router_id, $allowedRouters, true)) {
                return back()->with('error', 'This router is not assigned to you.')->withInput();
            }
        }

        $data = [
            'username' => $request->username,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'router_id' => $request->router_id,
            'hotspot_server' => $request->hotspot_server,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $client->update($data);

        return redirect()->route('reseller.clients.show', $client->id)
            ->with('success', 'Client updated successfully');
    }

    public function destroy($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->findOrFail($id);

        $this->disconnect->disconnect($client, 'deleted');

        try {
            $client->delete();
        } catch (\Throwable $e) {
            return back()->with('error', 'Cannot delete client: it is referenced by other records.');
        }

        return redirect()->route('reseller.clients.index')->with('success', 'Client deleted');
    }

    public function enable($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->findOrFail($id);

        $data = ['is_active' => true, 'status' => 'active'];

        // Pro-rate enabled days: compensate the client for the time it was disabled.
        if ($reseller->prorate_days && $client->disabled_at && $client->expire_at && $client->expire_at->isFuture()) {
            $downtimeMinutes = $client->disabled_at->diffInMinutes(now());
            if ($downtimeMinutes > 0) {
                $data['expire_at'] = $client->expire_at->copy()->addMinutes($downtimeMinutes);
            }
        }

        $data['disabled_at'] = null;

        $client->update($data);
        $this->disconnect->enable($client);

        return back()->with('success', 'Client enabled');
    }

    public function disable($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->findOrFail($id);

        $client->update(['is_active' => false, 'status' => 'inactive', 'disabled_at' => now()]);
        // Block at RADIUS and drop the live session, not just the local user.
        $this->disconnect->disconnect($client, 'disabled');

        return back()->with('success', 'Client disabled');
    }

    public function kick($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $client = $reseller->clients()->findOrFail($id);

        // Drop the live session/cookie without touching the credentials.
        $this->disconnect->disconnect($client, 'kicked', block: false);

        $client->update(['is_active' => false]);

        return back()->with('success', 'Client kicked');
    }
}
