<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\HotspotServer;
use App\Models\Package;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Services\ClientCredentialService;
use App\Services\ClientDisconnectService;
use App\Services\MikroTikService;
use App\Services\RadiusDeviceService;
use App\Services\RadiusSyncService;
use App\Services\ResellerService;
use App\Support\ConnectionMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    private MikroTikService $mikrotikService;

    private ResellerService $resellerService;

    private ClientDisconnectService $disconnect;

    public function __construct(
        MikroTikService $mikrotikService,
        ResellerService $resellerService,
        ClientDisconnectService $disconnect
    ) {
        $this->mikrotikService = $mikrotikService;
        $this->resellerService = $resellerService;
        $this->disconnect = $disconnect;
    }

    public function index(Request $request)
    {
        $query = Client::with(['package', 'sellingPackage.basePackage', 'voucher', 'router', 'activeSession']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('client_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('voucher', function ($vq) use ($search) {
                        $vq->where('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('status', 'active')->where(function ($q) {
                    $q->whereNull('expire_at')->orWhere('expire_at', '>', now());
                });
            } elseif ($status === 'expired') {
                $query->where(function ($q) {
                    $q->where('status', 'expired')
                        ->orWhere(function ($sq) {
                            $sq->whereNotNull('expire_at')->where('expire_at', '<=', now());
                        });
                });
            } elseif ($status === 'inactive') {
                $query->where('status', 'inactive');
            } else {
                $query->where('status', $status);
            }
        }

        if ($routerId = $request->input('router_id')) {
            $query->where('router_id', $routerId);
        }

        if ($registeredBy = $request->input('registered_by')) {
            $query->whereIn('registered_by', $registeredBy === 'self'
                ? ['self', 'self_registration']
                : [$registeredBy]);
        }

        $allowedPerPage = [100, 200, 300, 500, 1000, 3000, 5000];
        $perPageInput = $request->input('per_page', 100);
        $total = (clone $query)->count();

        if ($perPageInput === 'all') {
            $perPage = max($total, 1);
        } elseif (is_numeric($perPageInput) && in_array((int) $perPageInput, $allowedPerPage, true)) {
            $perPage = (int) $perPageInput;
        } else {
            $perPage = 100;
        }

        $clients = $query->latest()->paginate($perPage)->withQueryString();
        $perPageValue = $perPageInput === 'all' ? 'all' : $perPage;
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();

        $types = [
            'admin' => 'Fixt Client Users',
            'voucher' => 'Voucher Users',
            'self' => 'Self-Registered Users',
        ];
        $type = $request->has('registered_by') && isset($types[$request->input('registered_by')])
            ? $types[$request->input('registered_by')]
            : null;

        $sellingPackages = SellingPackage::where('status', true)->with(['router', 'basePackage'])->get();

        return view('admin.clients.index', compact('clients', 'routers', 'sellingPackages', 'type', 'perPageValue'));
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['clients' => []]);
        }

        $clients = Client::query()
            ->where(function ($query) use ($term) {
                $query->where('username', 'like', "%{$term}%")
                    ->orWhere('full_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('client_id', 'like', "%{$term}%");
            })
            ->orderBy('full_name')
            ->limit(8)
            ->get(['id', 'username', 'full_name', 'phone', 'status', 'registered_by', 'is_active'])
            ->map(fn (Client $client) => [
                'name' => $client->full_name ?: $client->username,
                'username' => $client->username,
                'phone' => $client->phone,
                'status' => $client->status,
                'registered_by' => $client->registered_by,
                'is_active' => $client->is_active,
                'url' => route('admin.clients.show', $client->id),
            ]);

        return response()->json(['clients' => $clients]);
    }

    public function create(Request $request)
    {
        $mode = ConnectionMode::hotspot();
        $isFix = $request->query('type') === 'fix';
        $sellingPackages = SellingPackage::where('status', true)->with(['router', 'basePackage'])->get();
        $basePackages = Package::where('status', true)->orderBy('name')->get();
        $routers = Router::where('auth_mode', $mode)->where('status', 'online')->get();
        $servers = HotspotServer::with('router')->orderBy('name')->get();

        $serversJson = $servers->map(fn ($s) => ['router_id' => $s->router_id, 'name' => $s->name])->values();
        $packagesJson = $sellingPackages->map(fn ($p) => [
            'id' => $p->id,
            'router_id' => $p->router_id,
            'name' => $p->name,
            'price' => number_format($p->price, 2),
            'duration_value' => $p->duration_value,
        ])->values();

        return view('admin.clients.create', compact('isFix', 'sellingPackages', 'basePackages', 'routers', 'servers', 'serversJson', 'packagesJson'));
    }

    public function store(Request $request)
    {
        $isFix = $request->input('form_type') === 'fix';

        $rules = [
            'username' => 'required|string|unique:clients,username',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'nid' => 'required|string|min:10|max:20',
            'email' => 'nullable|email',
            'expire_at' => 'nullable|date',
            'billing_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ];

        if ($isFix) {
            // A Fix client is admin-managed: package comes from the base
            // packages list, photos are optional, no router/server binding.
            // The credential is forced - user and pass are the same - so no
            // password field is offered or accepted.
            $rules['package_id'] = 'nullable|exists:packages,id';
            $rules['photo'] = 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048';
            $rules['nid_photo'] = 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048';
        } else {
            $rules['password'] = 'required|string|min:6';
            $rules['selling_package_id'] = 'nullable|exists:selling_packages,id';
            $rules['router_id'] = 'nullable|exists:routers,id';
            $rules['hotspot_server'] = 'nullable|string';
            $rules['photo'] = 'required|image|mimes:jpeg,jpg,png,webp|max:2048';
            $rules['nid_photo'] = 'required|image|mimes:jpeg,jpg,png,webp|max:2048';
        }

        $request->validate($rules);

        $admin = Auth::guard('admin')->user();

        if ($admin && $admin->clientsCount() >= (int) $admin->user_limit) {
            return back()->with('error', 'Client limit reached ('.$admin->user_limit.'). Please upgrade your subscription plan.')
                ->withInput();
        }

        if ($isFix) {
            $sellingPackage = null;
            $basePackage = $request->package_id ? Package::find($request->package_id) : null;
        } else {
            $sellingPackage = $request->selling_package_id ? SellingPackage::with('basePackage')->find($request->selling_package_id) : null;
            $basePackage = $sellingPackage?->basePackage;
        }

        $expireAt = $request->expire_at;
        if (! $expireAt && $sellingPackage && ($sellingPackage->duration_value || $sellingPackage->isRecurring())) {
            $expireAt = $sellingPackage->nextExpiry();
        }
        // For a Fix client the monthly billing date doubles as the current
        // term's expiry, then recurs month over month.
        if (! $expireAt && $isFix && $request->billing_date) {
            $expireAt = $request->billing_date;
        }

        $billingDate = $request->billing_date;
        if (! $billingDate && $basePackage?->isRecurring()) {
            $billingDate = now()->toDateString();
        }

        $photoPath = null;
        $nidPhotoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('clients', 'public');
        }
        if ($request->hasFile('nid_photo')) {
            $nidPhotoPath = $request->file('nid_photo')->store('clients/nid_photos', 'public');
        }

        $client = Client::create([
            'username' => $request->username,
            // A Fix client's login is the username itself - "user and pass are
            // the same" - so no separate credential is collected or stored.
            'password' => $isFix ? $request->username : $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'nid' => $request->nid,
            'email' => $request->email,
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $basePackage?->id,
            'router_id' => $request->router_id,
            'hotspot_server' => $request->hotspot_server,
            'photo' => $photoPath,
            'nid_photo' => $nidPhotoPath,
            'registered_by' => 'admin',
            'expire_at' => $expireAt,
            'billing_date' => $billingDate,
            'notes' => $request->notes,
            'status' => 'active',
            'is_active' => true,
        ]);

        // A Fix client is created in billing and nowhere else. Its RADIUS login
        // is written the first time it actually asks to log in and billing
        // answers yes (RadiusOnDemandService), so pushing rows here would seed
        // RADIUS with subscribers who never signed in.

        if ($request->router_id && $basePackage) {
            $router = Router::find($request->router_id);
            // A router row without an API login cannot be dialled; connect()
            // would throw on its null username rather than skip it.
            if ($router && filled($router->username) && filled($router->password)) {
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

        if ($client->reseller_id) {
            $this->resellerService->onClientActivated($client);
        }

        return redirect()->route('admin.clients.show', $client->id)
            ->with('success', 'Client created successfully');
    }

    public function show($id)
    {
        $client = Client::with(['package', 'router', 'transactions' => function ($q) {
            $q->latest()->limit(20);
        }])->findOrFail($id);

        return view('admin.clients.show', compact('client'));
    }

    public function edit($id)
    {
        $client = Client::with(['sellingPackage'])->findOrFail($id);
        $isFix = $client->registered_by === 'admin';
        $mode = ConnectionMode::hotspot();
        $sellingPackages = SellingPackage::where('status', true)->with(['router', 'basePackage'])->get();
        $basePackages = Package::where('status', true)->orderBy('name')->get();
        $routers = Router::where('auth_mode', $mode)->get();
        $servers = HotspotServer::with('router')->orderBy('name')->get();

        $serversJson = $servers->map(fn ($s) => ['router_id' => $s->router_id, 'name' => $s->name])->values();
        $packagesJson = $sellingPackages->map(fn ($p) => [
            'id' => $p->id,
            'router_id' => $p->router_id,
            'name' => $p->name,
            'price' => number_format($p->price, 2),
        ])->values();

        return view('admin.clients.edit', compact('client', 'isFix', 'sellingPackages', 'basePackages', 'routers', 'servers', 'serversJson', 'packagesJson'));
    }

    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $isFix = $request->input('form_type') === 'fix';

        $rules = [
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'nid' => 'nullable|string|min:10|max:20',
            'email' => 'nullable|email',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'nid_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'billing_date' => 'nullable|date',
        ];

        if ($isFix) {
            $rules['package_id'] = 'nullable|exists:packages,id';
        } else {
            $rules['selling_package_id'] = 'nullable|exists:selling_packages,id';
            $rules['router_id'] = 'nullable|exists:routers,id';
            $rules['hotspot_server'] = 'nullable|string';
            $rules['expire_at'] = 'nullable|date';
            $rules['status'] = 'required|in:active,inactive,suspended,expired';
            $rules['notes'] = 'nullable|string';
        }

        $request->validate($rules);

        $oldUsername = $client->username;
        $newUsername = $request->input('username', $client->username);

        if ($isFix) {
            // Simplified Fix form: only profile + base package + monthly
            // billing date are editable; the billing date is the term expiry.
            $sellingPackage = null;
            $basePackage = $request->package_id ? Package::find($request->package_id) : null;

            $data = [
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'nid' => $request->nid,
                'email' => $request->email,
                'billing_date' => $request->billing_date,
                'package_id' => $basePackage?->id,
                'speed_profile' => $basePackage?->user_profile,
                // The credential is forced to the username (user == pass), so a
                // rename is also a password change.
                'password' => $newUsername,
            ];

            if ($request->billing_date) {
                $data['expire_at'] = $request->billing_date;
            }
        } else {
            $sellingPackage = $request->selling_package_id ? SellingPackage::with('basePackage')->find($request->selling_package_id) : null;
            $basePackage = $sellingPackage?->basePackage;

            $data = $request->only([
                'full_name', 'phone', 'nid', 'email',
                'router_id', 'expire_at', 'billing_date', 'status', 'notes',
            ]);

            $data['selling_package_id'] = $sellingPackage?->id;
            $data['package_id'] = $basePackage?->id;
            $data['speed_profile'] = $basePackage?->user_profile;
            $data['hotspot_server'] = $request->hotspot_server;
        }

        if ($request->has('username') && $request->username !== $client->username) {
            $request->validate(['username' => 'unique:clients,username']);
            $data['username'] = $newUsername;
        }

        if ($request->hasFile('photo')) {
            if ($client->photo) {
                Storage::disk('public')->delete($client->photo);
            }
            $data['photo'] = $request->file('photo')->store('clients', 'public');
        }

        if ($request->hasFile('nid_photo')) {
            if ($client->nid_photo) {
                Storage::disk('public')->delete($client->nid_photo);
            }
            $data['nid_photo'] = $request->file('nid_photo')->store('clients/nid_photos', 'public');
        }

        if ($request->status === 'active') {
            $data['is_active'] = true;
        } elseif (in_array($request->status, ['inactive', 'suspended', 'expired'])) {
            $data['is_active'] = false;
        }

        // A password change has to reach the router and FreeRADIUS too, so it
        // is pulled out of the plain update and issued through the credential
        // service; otherwise the record and the live login drift apart.
        $newPassword = null;

        if ($request->has('password') && $request->password) {
            $request->validate(['password' => 'min:6']);
            $newPassword = $request->password;
            unset($data['password']);
        }

        $client->update($data);

        // Mirror the account state into RADIUS: a disabled/suspended/expired
        // client must stop authenticating on a RADIUS-backed hotspot even when
        // no local user exists on the router to disable.
        if (in_array($client->status, ['inactive', 'suspended', 'expired'], true)) {
            $this->disconnect->disconnect($client, 'status');
        } elseif ($client->status === 'active') {
            $this->disconnect->unblock($client);
        }

        // Fix clients own their RADIUS login directly (no subscription), so a
        // rename or package move is pushed straight to RADIUS: drop the old
        // username's login, then (re)issue the current one.
        if ($isFix) {
            $radius = app(RadiusSyncService::class);

            if ($oldUsername !== $newUsername) {
                $radius->revokeUsername($oldUsername);
            }

            $radius->grantBillingClient($client);
        }

        if ($newPassword !== null) {
            $issued = app(ClientCredentialService::class)->issue($client, $newPassword);

            if ($issued['errors'] !== []) {
                return redirect()->route('admin.clients.show', $client->id)
                    ->with('error', 'Client updated, but the new password was not fully applied: '.implode(' ', $issued['errors']));
            }
        }

        return redirect()->route('admin.clients.show', $client->id)
            ->with('success', 'Client updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        // Remove the local user only if the admin explicitly opted in, but the
        // RADIUS credentials and any live session always go, so a deleted
        // client cannot keep browsing on a stale session or cookie.
        $removeFromMikroTik = $request->boolean('delete_from_mikrotik');

        $this->disconnect->revoke($client, $removeFromMikroTik);

        if ($client->photo) {
            Storage::disk('public')->delete($client->photo);
        }
        if ($client->nid_photo) {
            Storage::disk('public')->delete($client->nid_photo);
        }

        $client->delete();

        return redirect()->route('admin.clients.index')
            ->with('success', 'Client deleted successfully');
    }

    public function enable(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $client->update([
            'is_active' => true,
            'status' => 'active',
        ]);

        // Lift the RADIUS block and re-enable any local user that disable()
        // turned off, on whichever router actually holds the account.
        $report = $this->disconnect->enable($client);
        $mikrotikBound = $report['routers'] > 0;

        if ($mikrotikBound) {
            $client->update(['mikrotik_bound' => true]);
        }

        if ($client->reseller_id) {
            $this->resellerService->onClientActivated($client);
        }

        $msg = 'Client enabled and activated successfully'.($mikrotikBound ? ' on router' : ' (router offline - will sync on connect)');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function disable(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $client->update(['is_active' => false, 'status' => 'inactive']);

        // Block at RADIUS AND drop the live session/cookie, so a client that is
        // already connected goes offline now instead of staying on until the
        // router happens to end the session.
        $this->disconnect->disconnect($client, 'disabled');

        $msg = 'Client set to inactive and disabled on router';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function kick(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        // Drop the live session/cookie but leave the credentials alone, so the
        // client can log straight back in.
        $this->disconnect->disconnect($client, 'kicked', block: false);

        $msg = 'User kicked offline successfully';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Fresh reset: clear every router-side trace (active session, cookies,
     * hosts, IP bindings, MAC/IP binding) for this user while KEEPING the
     * username and password intact.
     */
    public function refresh(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        // A fresh reset kicks the live session and clears the MAC/cookies but
        // keeps the username and password, so the same account can log in
        // again from a new device.
        $report = $this->disconnect->disconnect($client, 'refresh', block: false);

        // Release the device lock in RADIUS too (drop the MAC login, close the
        // accounting session) and forget the bound MAC in billing, so the
        // account is no longer tied to the old device.
        $devices = app(RadiusDeviceService::class)->unbind($client);

        $reached = $report['routers'] > 0;
        $cleared = $report['matched'] || $devices['macs'] > 0 || $devices['sessions'] > 0;

        if ($cleared) {
            $msg = 'User fresh reset successfully (MAC unbound, session removed, kept username & password)';
        } elseif (! $reached) {
            $msg = 'Could not reach a router. Local MAC was cleared only.';
        } else {
            $msg = 'No live session found on the router. Local MAC was cleared.';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => $cleared, 'message' => $msg]);
        }

        return back()->with($cleared ? 'success' : 'error', $msg);
    }

    /**
     * Bulk operations: refresh (fresh reset), active, inactive, delete.
     * $request->ids is a comma-separated (or array) list of client ids.
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:refresh,active,inactive,delete',
            'ids' => 'required',
        ]);

        $ids = is_array($request->ids)
            ? array_map('intval', $request->ids)
            : array_map('intval', explode(',', $request->ids));

        $clients = Client::whereIn('id', $ids)->get();
        if ($clients->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No clients selected'], 422);
        }

        $action = $request->action;
        $affected = 0;
        $onlineCount = 0;

        foreach ($clients as $client) {
            switch ($action) {
                case 'refresh':
                    // Kick the live session and clear the MAC/cookies, keeping
                    // the credentials so the account can log in from a new device.
                    $this->disconnect->disconnect($client, 'refresh', block: false);
                    app(RadiusDeviceService::class)->unbind($client);
                    $affected++;
                    break;

                case 'active':
                    $client->update(['is_active' => true, 'status' => 'active']);
                    $this->disconnect->enable($client);
                    if ($client->reseller_id) {
                        $this->resellerService->onClientActivated($client);
                    }
                    $affected++;
                    break;

                case 'inactive':
                    $client->update(['is_active' => false, 'status' => 'inactive']);
                    $this->disconnect->disconnect($client, 'inactive');
                    $affected++;
                    break;

                case 'delete':
                    $this->disconnect->revoke($client, true);
                    if ($client->photo) {
                        Storage::disk('public')->delete($client->photo);
                    }
                    if ($client->nid_photo) {
                        Storage::disk('public')->delete($client->nid_photo);
                    }
                    $client->delete();
                    $affected++;
                    break;
            }
        }

        $actionLabels = [
            'refresh' => 'refreshed',
            'active' => 'activated',
            'inactive' => 'deactivated',
            'delete' => 'deleted',
        ];

        return response()->json([
            'success' => true,
            'message' => "{$affected} client(s) {$actionLabels[$action]} successfully",
        ]);
    }
}
