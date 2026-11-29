<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\HotspotServer;
use App\Models\Package;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Services\MikroTikService;
use App\Services\RadiusSyncService;
use App\Support\ConnectionMode;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    private MikroTikService $mikrotikService;

    private RadiusSyncService $radiusSync;

    public function __construct(MikroTikService $mikrotikService, RadiusSyncService $radiusSync)
    {
        $this->mikrotikService = $mikrotikService;
        $this->radiusSync = $radiusSync;
    }

    public function index()
    {
        $mode = ConnectionMode::hotspot();
        $packages = Package::with('router')->latest()->paginate(20);
        $routers = Router::where('auth_mode', $mode)->get();

        return view('admin.packages.index', compact('packages', 'routers', 'mode'));
    }

    public function create()
    {
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();

        return view('admin.packages.create', compact('routers', 'mode'));
    }

    public function store(Request $request)
    {
        $mode = ConnectionMode::hotspot();

        $request->validate([
            'router_id' => ($mode === 'radius' ? 'nullable' : 'required').'|exists:routers,id',
            'name' => 'required|string|unique:packages,name',
            'description' => 'nullable|string',
            'type' => 'required|in:one_time,fix',
            'duration' => 'required_if:type,one_time|nullable|integer|min:1',
            'duration_type' => 'required_if:type,one_time|nullable|in:hours,days,months',
            'price' => 'required|numeric|min:0',
            'speed_limit' => 'nullable|string',
            'rate_limit_up' => 'nullable|string',
            'rate_limit_down' => 'nullable|string',
            'data_cap' => 'nullable|integer|min:0',
            'device_limit' => 'nullable|integer|min:0',
            'user_profile' => 'nullable|string',
            'burst_limit' => 'nullable|string',
            'burst_threshold' => 'nullable|string',
            'burst_time' => 'nullable|string',
            'priority' => 'nullable|integer|min:0|max:8',
            'bulk_price' => 'nullable|numeric|min:0',
            'reseller_cost' => 'nullable|numeric|min:0',
        ]);

        $package = Package::create($request->only([
            'router_id', 'name', 'description', 'type', 'price',
            'speed_limit', 'rate_limit_up', 'rate_limit_down', 'data_cap', 'device_limit',
            'user_profile', 'burst_limit', 'burst_threshold', 'burst_time',
            'priority',
        ]) + [
            'duration_value' => $this->packageDurationValue($request),
            'status' => true,
        ]);

        $this->radiusSync->syncPackageGroup($package);
        $this->syncSellingPackage($package, $request);

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package created successfully');
    }

    public function edit($id)
    {
        $package = Package::findOrFail($id);
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();
        $sellingPackage = SellingPackage::where('base_package_id', $package->id)->first();

        return view('admin.packages.edit', compact('package', 'routers', 'mode', 'sellingPackage'));
    }

    public function update(Request $request, $id)
    {
        $package = Package::findOrFail($id);
        $mode = ConnectionMode::hotspot();

        $request->validate([
            'router_id' => ($mode === 'radius' ? 'nullable' : 'required').'|exists:routers,id',
            'name' => 'required|string|unique:packages,name,'.$id,
            'description' => 'nullable|string',
            'type' => 'required|in:one_time,fix',
            'duration' => 'required_if:type,one_time|nullable|integer|min:1',
            'duration_type' => 'required_if:type,one_time|nullable|in:hours,days,months',
            'price' => 'required|numeric|min:0',
            'speed_limit' => 'nullable|string',
            'rate_limit_up' => 'nullable|string',
            'rate_limit_down' => 'nullable|string',
            'data_cap' => 'nullable|integer|min:0',
            'device_limit' => 'nullable|integer|min:0',
            'user_profile' => 'nullable|string',
            'burst_limit' => 'nullable|string',
            'burst_threshold' => 'nullable|string',
            'burst_time' => 'nullable|string',
            'priority' => 'nullable|integer|min:0|max:8',
            'status' => 'boolean',
            'bulk_price' => 'nullable|numeric|min:0',
            'reseller_cost' => 'nullable|numeric|min:0',
        ]);

        $package->update($request->only([
            'router_id', 'name', 'description', 'type', 'price',
            'speed_limit', 'rate_limit_up', 'rate_limit_down', 'data_cap', 'device_limit',
            'user_profile', 'burst_limit', 'burst_threshold', 'burst_time',
            'priority', 'status',
        ]) + [
            'duration_value' => $this->packageDurationValue($request),
        ]);

        $this->radiusSync->syncPackageGroup($package);
        $this->syncSellingPackage($package, $request);

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $package = Package::findOrFail($id);

        if ($package->clients()->count() > 0) {
            return back()->with('error', 'এই Package এর অধীনে client আছে। আগে client ডিলিট করুন, তারপর package ডিলিট করুন।');
        }

        if ($request->boolean('delete_profile_from_mikrotik') && $package->user_profile) {
            if ($package->router) {
                $this->mikrotikService->connect($package->router);
                if ($this->mikrotikService->isConnected()) {
                    $this->mikrotikService->removeHotspotProfile($package->user_profile);
                    $this->mikrotikService->disconnect($package->router->ip_address);
                }
            }
        }

        $package->delete();

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package deleted successfully'.($request->boolean('delete_profile_from_mikrotik') ? ' (MikroTik profile removed if reachable)' : ''));
    }

    /**
     * In RADIUS mode a plan is sold from a single "Add Package" screen, so the
     * saved package is mirrored into its linked selling package. That keeps the
     * client / voucher / reseller / landing flows - which all key off
     * selling_packages - working without the operator filling a second form.
     */
    private function syncSellingPackage(Package $package, Request $request): void
    {
        if (ConnectionMode::hotspot() !== 'radius') {
            return;
        }

        $routerId = $package->router_id
            ?: Router::where('auth_mode', 'radius')->value('id');

        if (! $routerId) {
            return;
        }

        $selling = SellingPackage::firstOrNew(['base_package_id' => $package->id]);

        $selling->fill([
            'router_id' => $routerId,
            'name' => $package->name,
            'description' => $package->description,
            'price' => $package->price,
            'duration_value' => $package->duration_value,
            'device_limit' => $package->device_limit,
            'status' => $package->status,
        ]);

        if ($request->filled('bulk_price')) {
            $selling->bulk_price = $request->input('bulk_price');
        }

        if ($request->filled('reseller_cost')) {
            $selling->reseller_cost = $request->input('reseller_cost');
        }

        $selling->save();
    }

    public function syncIndex(Request $request)
    {
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();
        $selectedRouterId = $request->input('router_id');

        return view('admin.packages.sync', compact('routers', 'selectedRouterId'));
    }

    public function syncFetchData(Request $request)
    {
        $request->validate(['router_id' => 'required|exists:routers,id']);
        $router = Router::findOrFail($request->router_id);

        if ($router->auth_mode !== 'api') {
            return response()->json(['success' => false, 'message' => 'Sync is only available for API mode routers']);
        }

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return response()->json(['success' => false, 'message' => 'Failed to connect to router']);
            }

            $servers = $this->mikrotikService->getHotspotServers();
            $profiles = $this->mikrotikService->getHotspotProfiles();
            $users = $this->mikrotikService->getHotspotUsers();

            if (empty($profiles) && is_array($users)) {
                $profiles = array_values(array_filter($users, fn ($u) => isset($u['rate-limit']) || isset($u['keepalive-timeout'])));
            }

            if (empty($servers) && is_array($users)) {
                $serverMap = [];
                foreach ($users as $u) {
                    $s = $u['server'] ?? null;
                    if ($s && $s !== 'all' && ! str_starts_with($s, '*') && ! isset($serverMap[$s])) {
                        $serverMap[$s] = ['name' => $s, 'address' => '', 'interface' => '', 'profile' => ''];
                    }
                }
                $servers = array_values($serverMap);
            }

            $activeUsers = $this->mikrotikService->getHotspotActive();
            $this->mikrotikService->disconnect($router->ip_address);

            $existingServers = $router->hotspotServers()->pluck('name')->all();
            $existingPackages = $router->packages()->pluck('name')->all();
            $existingClients = $router->clients()->pluck('username')->all();

            return response()->json([
                'success' => true,
                'servers' => is_array($servers) ? $servers : [],
                'profiles' => is_array($profiles) ? $profiles : [],
                'activeUsers' => is_array($activeUsers) ? $activeUsers : [],
                'existingServers' => $existingServers,
                'existingPackages' => $existingPackages,
                'existingClients' => $existingClients,
            ]);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function syncFetchClients(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'server' => 'required|string|max:255',
            'profile' => 'required|string|max:255',
        ]);

        $router = Router::findOrFail($request->router_id);

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return response()->json(['success' => false, 'message' => 'Failed to connect to router']);
            }

            $users = $this->mikrotikService->getHotspotUsersByServerAndProfile(
                $request->server,
                $request->profile
            );

            if (empty($users) || ! is_array($users)) {
                $allActive = $this->mikrotikService->getHotspotActive();
                if (is_array($allActive)) {
                    $users = array_values(array_filter($allActive, function ($u) use ($request) {
                        $uServer = $u['server'] ?? '';
                        $uProfile = $u['profile'] ?? '';

                        return ($uServer === $request->server || $uServer === 'all')
                            && ($request->profile === '__all__' || $uProfile === $request->profile);
                    }));
                    foreach ($users as &$u) {
                        $u['name'] = $u['user'] ?? $u['name'] ?? '';
                    }
                    unset($u);
                }
            }

            $this->mikrotikService->disconnect($router->ip_address);

            return response()->json([
                'success' => true,
                'users' => is_array($users) ? $users : [],
            ]);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function syncServersStore(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'servers' => 'required|array|min:1',
            'servers.*' => 'string|max:255',
        ]);

        $router = Router::findOrFail($request->router_id);

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $live = $this->mikrotikService->getHotspotServers();
            $this->mikrotikService->disconnect($router->ip_address);

            $selected = array_flip($request->input('servers'));
            $synced = 0;

            if (is_array($live)) {
                foreach ($live as $server) {
                    $name = $server['name'] ?? null;
                    if (! $name || ! isset($selected[$name])) {
                        continue;
                    }

                    HotspotServer::updateOrCreate(
                        [
                            'router_id' => $router->id,
                            'name' => $name,
                        ],
                        [
                            'address' => $server['address'] ?? null,
                            'interface' => $server['interface'] ?? null,
                            'profile' => $server['profile'] ?? null,
                            'status' => isset($server['disabled']) && $server['disabled'] === 'true' ? false : true,
                        ]
                    );
                    $synced++;
                }
            }

            $router->update(['hotspot_server' => $request->input('servers')[0], 'last_sync' => now()]);

            return back()->with('success', "Synced {$synced} hotspot servers from MikroTik");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Server sync failed: '.$e->getMessage());
        }
    }

    public function syncStore(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'profiles' => 'required|array|min:1',
            'profiles.*' => 'string|max:255',
        ]);

        $router = Router::findOrFail($request->router_id);

        if ($router->auth_mode !== 'api') {
            return back()->with('error', 'Package sync is only available for API mode routers');
        }

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $live = $this->mikrotikService->getHotspotProfiles();
            $this->mikrotikService->disconnect($router->ip_address);

            if (! is_array($live)) {
                return back()->with('error', 'Failed to fetch hotspot profiles from router');
            }

            $selected = array_flip($request->input('profiles'));
            $synced = 0;

            foreach ($live as $profile) {
                $name = $profile['name'] ?? null;
                if (! $name || $name === 'default' || ! isset($selected[$name])) {
                    continue;
                }

                $rateLimit = $profile['rate-limit'] ?? '';
                $uptime = $profile['session-timeout'] ?? '';
                $durationMinutes = $this->mikrotikDurationToMinutes($uptime);

                $uploadLimit = '';
                $downloadLimit = '';
                if ($rateLimit) {
                    $parts = explode('/', $rateLimit);
                    $uploadLimit = $parts[0] ?? '';
                    $downloadLimit = $parts[1] ?? $parts[0] ?? '';
                }

                Package::updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'name' => $name,
                    ],
                    [
                        'type' => $durationMinutes ? 'one_time' : 'fix',
                        'duration_value' => $durationMinutes,
                        'price' => 0,
                        'duration_hours' => $durationMinutes ? $durationMinutes / 60 : null,
                        'speed_up' => $uploadLimit,
                        'speed_down' => $downloadLimit,
                        'user_profile' => $name,
                        'description' => "Synced from MikroTik profile: {$name}",
                    ]
                );
                $synced++;
            }

            $router->update(['last_sync' => now()]);

            return back()->with('success', "Synced {$synced} packages from MikroTik");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Package sync failed: '.$e->getMessage());
        }
    }

    public function syncClientsStore(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'users' => 'required|array|min:1',
            'users.*' => 'string|max:255',
            'server' => 'required|string|max:255',
            'profile' => 'required|string|max:255',
        ]);

        $router = Router::findOrFail($request->router_id);
        $selected = array_flip($request->input('users'));

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $live = $this->mikrotikService->getHotspotUsersByServerAndProfile(
                $request->server,
                $request->profile
            );

            if (empty($live) || ! is_array($live)) {
                $allActive = $this->mikrotikService->getHotspotActive();
                if (is_array($allActive)) {
                    $live = array_values(array_filter($allActive, function ($u) use ($request) {
                        $uServer = $u['server'] ?? '';
                        $uProfile = $u['profile'] ?? '';

                        return ($uServer === $request->server || $uServer === 'all')
                            && ($request->profile === '__all__' || $uProfile === $request->profile);
                    }));
                    foreach ($live as &$u) {
                        $u['name'] = $u['user'] ?? $u['name'] ?? '';
                    }
                    unset($u);
                }
            }

            $this->mikrotikService->disconnect($router->ip_address);

            if (! is_array($live)) {
                return back()->with('error', 'Failed to fetch hotspot users from router');
            }

            $synced = 0;
            $skipped = 0;

            foreach ($live as $user) {
                $username = $user['name'] ?? null;
                if (! $username || ! isset($selected[$username])) {
                    continue;
                }

                $existing = Client::where('router_id', $router->id)
                    ->where('username', $username)
                    ->first();

                if ($existing) {
                    $skipped++;

                    continue;
                }

                $userProfile = $user['profile'] ?? ($request->profile === '__all__' ? null : $request->profile);
                $package = Package::where('router_id', $router->id)
                    ->where('user_profile', $userProfile)
                    ->first();

                Client::create([
                    'router_id' => $router->id,
                    'username' => $username,
                    'password' => $user['password'] ?? '',
                    'full_name' => $user['name'] ?? $username,
                    'status' => isset($user['disabled']) && $user['disabled'] === 'true' ? 'inactive' : 'active',
                    'registered_by' => 'admin',
                    'speed_profile' => $userProfile,
                    'hotspot_server' => $request->server,
                    'package_id' => $package?->id,
                    'is_active' => ! (isset($user['disabled']) && $user['disabled'] === 'true'),
                    'mikrotik_bound' => true,
                ]);
                $synced++;
            }

            $router->update(['last_sync' => now()]);

            $message = "Synced {$synced} clients from MikroTik";
            if ($skipped > 0) {
                $message .= ", skipped {$skipped} existing";
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Client sync failed: '.$e->getMessage());
        }
    }

    private function durationToMinutes($value, ?string $type): int
    {
        return match ($type) {
            'hours' => (int) $value * 60,
            'months' => (int) $value * 43200,
            default => (int) $value * 1440,
        };
    }

    /**
     * Fix packages ignore the duration fields (expiry is addMonthNoOverflow),
     * but we still store a 1-month fallback for any consumer that reads
     * duration_value directly (vouchers, landing pages).
     */
    private function packageDurationValue(Request $request): int
    {
        if ($request->input('type') === 'fix') {
            return 43200;
        }

        return $this->durationToMinutes($request->input('duration'), $request->input('duration_type'));
    }

    private function mikrotikDurationToMinutes(?string $duration): ?int
    {
        if (! $duration || $duration === '0s') {
            return null;
        }

        preg_match_all('/(\d+)([wdhms])/', $duration, $matches, PREG_SET_ORDER);
        $seconds = 0;
        $multipliers = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1];

        foreach ($matches as $match) {
            $seconds += (int) $match[1] * $multipliers[$match[2]];
        }

        return $seconds > 0 ? (int) ceil($seconds / 60) : null;
    }
}
