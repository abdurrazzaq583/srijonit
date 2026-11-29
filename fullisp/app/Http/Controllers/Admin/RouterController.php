<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\HotspotServer;
use App\Models\Package;
use App\Models\Router;
use App\Services\HotspotService;
use App\Services\MikroTikService;
use App\Support\ConnectionMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RouterController extends Controller
{
    private MikroTikService $mikrotikService;

    private HotspotService $hotspotService;

    public function __construct(MikroTikService $mikrotikService, HotspotService $hotspotService)
    {
        $this->mikrotikService = $mikrotikService;
        $this->hotspotService = $hotspotService;
    }

    public function index()
    {
        $mode = ConnectionMode::hotspot();
        $routers = Router::withCount('hotspotServers')
            ->where('auth_mode', $mode)
            ->latest()
            ->get();

        return view('admin.routers.index', compact('routers', 'mode'));
    }

    public function configure(Request $request, $id)
    {
        $router = Router::findOrFail($id);
        $mode = ConnectionMode::hotspot();

        $syncedServers = $router->hotspotServers()->latest()->get();
        $liveServers = [];
        $connected = false;
        $error = null;

        if ($router->auth_mode === 'api') {
            try {
                $this->mikrotikService->connect($router);

                if ($this->mikrotikService->isConnected()) {
                    $connected = true;
                    $liveServers = $this->mikrotikService->getHotspotServers();
                    $this->mikrotikService->disconnect($router->ip_address);
                } else {
                    $error = 'Failed to connect to router. Check connection details.';
                }
            } catch (\Exception $e) {
                $this->mikrotikService->disconnect($router->ip_address);
                $error = $e->getMessage();
            }
        }

        $existingServers = $syncedServers->pluck('name')->all();

        return view('admin.routers.configure', compact(
            'router',
            'mode',
            'syncedServers',
            'liveServers',
            'connected',
            'error',
            'existingServers'
        ));
    }

    public function checkConnectionById($id)
    {
        $router = Router::findOrFail($id);

        if ($router->auth_mode === 'radius') {
            $result = $this->radiusReachabilityCheck($router->ip_address, (int) ($router->api_port ?: 8728));
            $payload = $result->getData(true);
            $router->update(['status' => $payload['success'] ? 'online' : 'offline']);

            return $result;
        }

        try {
            $connected = $this->mikrotikService->connect($router);

            if ($connected && $this->mikrotikService->isConnected()) {
                $identity = $this->mikrotikService->getSystemIdentity();
                $resource = $this->mikrotikService->getSystemResource();
                $this->mikrotikService->disconnect($router->ip_address);

                $router->update(['status' => 'online', 'last_sync' => now()]);

                return response()->json([
                    'success' => true,
                    'message' => 'Connection successful!',
                    'identity' => $identity['name'] ?? $router->name,
                    'version' => $resource['version'] ?? 'Unknown',
                    'uptime' => $resource['uptime'] ?? 'Unknown',
                ]);
            }

            $this->mikrotikService->disconnect($router->ip_address);
            $router->update(['status' => 'offline']);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed. Check IP, port, username and password.',
            ]);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);
            $router->update(['status' => 'offline']);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
            ]);
        }
    }

    public function create()
    {
        $mode = ConnectionMode::hotspot();

        return view('admin.routers.create', compact('mode'));
    }

    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string|unique:routers,name',
            'ip_address' => 'required|string|max:255',
            'mac_address' => 'nullable|string',
            'location' => 'nullable|string',
            'hotspot_interface' => 'nullable|string',
            'hotspot_server' => 'nullable|string',
            'address_pool' => 'nullable|string',
            'gateway' => 'nullable|string',
            'dns_server' => 'nullable|string',
            'dhcp_pool_start' => 'nullable|string',
            'dhcp_pool_end' => 'nullable|string',
            'network' => 'nullable|string',
            'dns_name' => 'nullable|string',
            'login_url' => 'nullable|string',
            'mac_auth' => 'nullable|boolean',
            'trial_enabled' => 'nullable|boolean',
            'trial_time' => 'nullable|integer|min:1',
            'trial_bandwidth_up' => 'nullable|string',
            'trial_bandwidth_down' => 'nullable|string',
            'idle_timeout' => 'nullable|integer|min:0',
            'session_timeout' => 'nullable|integer|min:0',
            'auth_mode' => 'required|in:api,radius',
            'notes' => 'nullable|string',
        ];

        // API mode logs in with the API port, so it is mandatory there. RADIUS mode
        // only uses it for the reachability probe, which falls back to 8728.
        $rules['api_port'] = $request->auth_mode === 'api'
            ? 'required|integer|min:1|max:65535'
            : 'nullable|integer|min:1|max:65535';
        if ($request->auth_mode === 'api') {
            $rules['username'] = 'required|string';
            $rules['password'] = 'required|string';
        }
        if ($request->auth_mode === 'radius') {
            $rules = $this->applyRadiusRules($rules);
        }

        $request->validate($rules);

        $data = array_filter($request->only([
            'name', 'ip_address', 'mac_address', 'api_port', 'username', 'password',
            'location', 'hotspot_interface', 'hotspot_server', 'address_pool',
            'gateway', 'dns_server', 'dhcp_pool_start', 'dhcp_pool_end', 'network',
            'dns_name', 'login_url', 'mac_auth', 'trial_enabled', 'trial_time',
            'trial_bandwidth_up', 'trial_bandwidth_down', 'idle_timeout', 'session_timeout',
            'auth_mode', 'radius_server', 'radius_port', 'radius_secret',
            'accounting_port', 'coa_port', 'interim_interval', 'notes',
        ]), fn ($v) => $v !== null && $v !== '');

        $router = Router::create($data);

        if ($router->auth_mode === 'api') {
            try {
                $this->mikrotikService->connect($router);
                if ($this->mikrotikService->isConnected()) {
                    $systemInfo = $this->mikrotikService->getSystemResource();
                    $identity = $this->mikrotikService->getSystemIdentity();
                    $this->mikrotikService->disconnect($router->ip_address);

                    $update = ['status' => 'online', 'last_sync' => now()];
                    if ($systemInfo) {
                        $update['system_info'] = $systemInfo;
                    }
                    if ($identity && isset($identity['name'])) {
                        $update['name'] = $identity['name'];
                    }
                    $router->update($update);
                }
            } catch (\Exception $e) {
                $router->update(['status' => 'offline']);
            }
        } else {
            $router->update(['status' => 'online']);
        }

        return redirect()->route('admin.routers.index')
            ->with('success', 'Router added successfully');
    }

    public function show($id)
    {
        $router = Router::findOrFail($id);
        $state = null;

        if ($router->status === 'online') {
            $state = $this->getStateData($router);
        }

        $packages = $router->packages()->get();
        $clients = $router->clients()->get();

        return view('admin.routers.show', compact('router', 'state', 'packages', 'clients'));
    }

    public function edit($id)
    {
        $router = Router::findOrFail($id);
        $mode = ConnectionMode::hotspot();

        if ($router->auth_mode !== $mode) {
            return redirect()->route('admin.routers.index')
                ->with('error', 'এই Router '.strtoupper($router->auth_mode).' মোডে আছে। বর্তমানে '.strtoupper($mode).' মোড চালু আছে। মোড পরিবর্তন করে আবার চেষ্টা করুন।');
        }

        return view('admin.routers.edit', compact('router', 'mode'));
    }

    public function update(Request $request, $id)
    {
        $router = Router::findOrFail($id);

        $rules = [
            'name' => 'required|string|unique:routers,name,'.$router->id,
            'ip_address' => 'required|string|max:255',
            'mac_address' => 'nullable|string',
            'location' => 'nullable|string',
            'hotspot_interface' => 'nullable|string',
            'hotspot_server' => 'nullable|string',
            'address_pool' => 'nullable|string',
            'gateway' => 'nullable|string',
            'dns_server' => 'nullable|string',
            'dhcp_pool_start' => 'nullable|string',
            'dhcp_pool_end' => 'nullable|string',
            'network' => 'nullable|string',
            'dns_name' => 'nullable|string',
            'login_url' => 'nullable|string',
            'mac_auth' => 'nullable|boolean',
            'trial_enabled' => 'nullable|boolean',
            'trial_time' => 'nullable|integer|min:1',
            'trial_bandwidth_up' => 'nullable|string',
            'trial_bandwidth_down' => 'nullable|string',
            'idle_timeout' => 'nullable|integer|min:0',
            'session_timeout' => 'nullable|integer|min:0',
            'auth_mode' => 'required|in:api,radius',
            'notes' => 'nullable|string',
        ];

        // API mode logs in with the API port, so it is mandatory there. RADIUS mode
        // only uses it for the reachability probe, which falls back to 8728.
        $rules['api_port'] = $request->auth_mode === 'api'
            ? 'required|integer|min:1|max:65535'
            : 'nullable|integer|min:1|max:65535';
        if ($request->auth_mode === 'api') {
            $rules['username'] = 'required|string';
            $rules['password'] = $router->password ? 'nullable|string' : 'required|string';
        }
        if ($request->auth_mode === 'radius') {
            $rules = $this->applyRadiusRules($rules);
        }

        $request->validate($rules);

        $data = array_filter($request->only([
            'name', 'ip_address', 'mac_address', 'api_port', 'username', 'password',
            'location', 'hotspot_interface', 'hotspot_server', 'address_pool',
            'gateway', 'dns_server', 'dhcp_pool_start', 'dhcp_pool_end', 'network',
            'dns_name', 'login_url', 'mac_auth', 'trial_enabled', 'trial_time',
            'trial_bandwidth_up', 'trial_bandwidth_down', 'idle_timeout', 'session_timeout',
            'auth_mode', 'radius_server', 'radius_port', 'radius_secret',
            'accounting_port', 'coa_port', 'interim_interval', 'notes',
        ]), fn ($v) => $v !== null && $v !== '');

        if (! empty($request->password)) {
            $data['password'] = $request->password;
        } else {
            unset($data['password']);
        }

        $router->update($data);

        return redirect()->route('admin.routers.show', $router->id)
            ->with('success', 'Router updated successfully');
    }

    public function destroy($id)
    {
        $router = Router::findOrFail($id);

        if ($router->clients()->count() > 0) {
            return back()->with('error', 'এই Router এর অধীনে client আছে। আগে client ডিলিট করুন, তারপর router ডিলিট করুন।');
        }

        if ($router->packages()->count() > 0) {
            return back()->with('error', 'এই Router এর অধীনে package আছে। আগে package ডিলিট করুন, তারপর router ডিলিট করুন।');
        }

        $router->delete();

        return redirect()->route('admin.routers.index')
            ->with('success', 'Router deleted successfully');
    }

    /**
     * Delete a synced HotspotServer from the system. If the admin opts in,
     * also remove the Hotspot server (and its profile) from MikroTik.
     */
    public function destroyServer(Request $request, $id, $serverId)
    {
        $router = Router::findOrFail($id);
        $server = HotspotServer::where('router_id', $router->id)->findOrFail($serverId);

        if ($request->boolean('delete_server_from_mikrotik')) {
            try {
                $this->mikrotikService->connect($router);
                if ($this->mikrotikService->isConnected()) {
                    $this->mikrotikService->removeHotspotServer($server->name);
                    if ($server->profile) {
                        $this->mikrotikService->removeHotspotProfile($server->profile);
                    }
                    $this->mikrotikService->disconnect($router->ip_address);
                }
            } catch (\Exception $e) {
                $this->mikrotikService->disconnect($router->ip_address);

                return back()->with('error', 'Could not remove server from MikroTik: '.$e->getMessage());
            }
        }

        $server->delete();

        return back()->with('success', 'Synced server deleted'.($request->boolean('delete_server_from_mikrotik') ? ' (removed from MikroTik if reachable)' : ''));
    }

    public function checkConnection(Request $request)
    {
        $request->validate([
            'ip_address' => 'required|string|max:255',
            'api_port' => 'nullable|integer|min:1|max:65535',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'router_id' => 'nullable|integer',
            'auth_mode' => 'nullable|in:api,radius',
        ]);

        if ($request->auth_mode === 'radius') {
            return $this->radiusReachabilityCheck($request->ip_address, (int) ($request->api_port ?: 8728));
        }

        $password = $request->password;

        if (! $password && $request->router_id) {
            $saved = Router::find($request->router_id);
            if ($saved) {
                $password = $saved->password;
            }
        }

        if (! $password) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a password to test, or save the router first.',
            ]);
        }

        $tempRouter = new Router([
            'ip_address' => $request->ip_address,
            'api_port' => $request->api_port ?: 8728,
            'username' => $request->username ?: 'admin',
            'password' => $password,
        ]);

        try {
            $connected = $this->mikrotikService->connect($tempRouter);

            if ($connected && $this->mikrotikService->isConnected()) {
                $identity = $this->mikrotikService->getSystemIdentity();
                $resource = $this->mikrotikService->getSystemResource();
                $this->mikrotikService->disconnect($request->ip_address);

                $detail = '';
                if (! empty($identity['name'])) {
                    $detail = $identity['name'].(! empty($resource['version']) ? ' - v'.$resource['version'] : '');
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Connection successful!',
                    'identity' => $identity['name'] ?? 'Unknown',
                    'version' => $resource['version'] ?? 'Unknown',
                    'uptime' => $resource['uptime'] ?? 'Unknown',
                    'detail' => $detail,
                ]);
            }

            $this->mikrotikService->disconnect($request->ip_address);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed. Check IP, port, username and password.',
            ]);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($request->ip_address);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * RADIUS-mode routers are registered with FreeRADIUS as a NAS, so what is
     * mandatory is the link FreeRADIUS authenticates against: the shared
     * secret and the two ports it listens on. Everything else on the form is
     * optional, including the RouterOS login, because nothing in RADIUS mode
     * reaches the router over the MikroTik API.
     *
     * @param  array<string, string>  $rules
     * @return array<string, string>
     */
    private function applyRadiusRules(array $rules): array
    {
        $rules['radius_secret'] = 'required|string|max:255';
        $rules['radius_port'] = 'required|integer|min:1|max:65535';
        $rules['accounting_port'] = 'required|integer|min:1|max:65535';
        $rules['coa_port'] = 'nullable|integer|min:1|max:65535';
        $rules['radius_server'] = 'nullable|string|max:255';
        $rules['username'] = 'nullable|string|max:255';
        $rules['password'] = 'nullable|string|max:255';
        $rules['interim_interval'] = ['nullable', 'string', 'regex:/^\d{2}:\d{2}:\d{2}$/'];

        return $rules;
    }

    private function radiusReachabilityCheck(string $ip, int $port): JsonResponse
    {
        $ports = array_values(array_unique(array_filter([
            $port, 8728, 8291, 443, 80, 22,
        ], fn ($p) => $p > 0 && $p < 65536)));

        foreach ($ports as $p) {
            $fp = @fsockopen($ip, $p, $errno, $errstr, 2);
            if ($fp) {
                fclose($fp);

                return response()->json([
                    'success' => true,
                    'message' => 'Router is reachable from this software.',
                    'identity' => 'RADIUS mode router',
                    'detail' => 'Port '.$p.' is open',
                ]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Router is not reachable. Check IP address and network connectivity.',
        ]);
    }

    public function getState(Request $request, $id)
    {
        $router = Router::findOrFail($id);

        try {
            $state = $this->getStateData($router);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($state);
            }

            if (! empty($state['connected'])) {
                $router->update(['status' => 'online', 'last_sync' => now()]);

                return back()->with('state', $state)->with('success', 'Router connected successfully!');
            }

            $router->update(['status' => 'offline']);

            return back()->with('state', $state)->with('error', $state['message'] ?? 'Cannot connect to router');
        } catch (\Exception $e) {
            $router->update(['status' => 'offline']);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['connected' => false, 'message' => $e->getMessage()]);
            }

            return back()->with('error', 'Connection failed: '.$e->getMessage());
        }
    }

    public function syncPackages($id)
    {
        $router = Router::findOrFail($id);

        if ($router->auth_mode !== 'api') {
            return back()->with('error', 'Package sync is only available for API mode routers');
        }

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $profiles = $this->mikrotikService->getHotspotProfiles();
            $this->mikrotikService->disconnect($router->ip_address);

            if (! is_array($profiles)) {
                return back()->with('error', 'Failed to fetch hotspot profiles from router');
            }

            $synced = 0;
            foreach ($profiles as $profile) {
                $name = $profile['name'] ?? null;
                if (! $name || $name === 'default') {
                    continue;
                }

                $rateLimit = $profile['rate-limit'] ?? '';
                $uptime = $profile['session-timeout'] ?? '';
                $idle = $profile['idle-timeout'] ?? '';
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

            return back()->with('error', 'Sync failed: '.$e->getMessage());
        }
    }

    public function syncUsers($id)
    {
        $router = Router::findOrFail($id);

        if ($router->auth_mode !== 'api') {
            return back()->with('error', 'User sync is only available for API mode routers');
        }

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $users = $this->mikrotikService->getHotspotUsers();
            $this->mikrotikService->disconnect($router->ip_address);

            if (! is_array($users)) {
                return back()->with('error', 'Failed to fetch hotspot users from router');
            }

            $synced = 0;
            foreach ($users as $user) {
                $name = $user['name'] ?? null;
                if (! $name) {
                    continue;
                }

                $existing = Client::where('router_id', $router->id)
                    ->where('username', $name)
                    ->first();

                if (! $existing) {
                    $userProfile = $user['profile'] ?? null;
                    $package = Package::where('router_id', $router->id)
                        ->where('user_profile', $userProfile)
                        ->first();
                    $isActive = ! (isset($user['disabled']) && $user['disabled'] === 'true');

                    Client::create([
                        'router_id' => $router->id,
                        'username' => $name,
                        'password' => $user['password'] ?? '',
                        'full_name' => $name,
                        'status' => $isActive ? 'active' : 'inactive',
                        'registered_by' => 'admin',
                        'speed_profile' => $userProfile,
                        'hotspot_server' => $user['server'] ?? $router->hotspot_server,
                        'package_id' => $package?->id,
                        'is_active' => $isActive,
                        'mikrotik_bound' => true,
                    ]);
                    $synced++;
                }
            }

            $router->update(['last_sync' => now()]);

            return back()->with('success', "Synced {$synced} new users from MikroTik");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Sync failed: '.$e->getMessage());
        }
    }

    private function getStateData(Router $router): array
    {
        $this->mikrotikService->connect($router);

        if (! $this->mikrotikService->isConnected()) {
            return ['connected' => false, 'message' => 'Cannot connect to router'];
        }

        $identity = $this->mikrotikService->getSystemIdentity();
        $resource = $this->mikrotikService->getSystemResource();
        $active = $this->mikrotikService->getHotspotActive();
        $users = $this->mikrotikService->getHotspotUsers();
        $profiles = $this->mikrotikService->getHotspotProfiles();

        $this->mikrotikService->disconnect($router->ip_address);

        return [
            'connected' => true,
            'identity' => $identity,
            'resource' => $resource,
            'active_sessions' => is_array($active) ? $active : [],
            'active_count' => is_array($active) ? count($active) : 0,
            'total_users' => is_array($users) ? count($users) : 0,
            'user_count' => is_array($users) ? count($users) : 0,
            'profiles' => is_array($profiles) ? $profiles : [],
        ];
    }

    public function kickAll($id)
    {
        $router = Router::findOrFail($id);

        $this->mikrotikService->connect($router);
        if (! $this->mikrotikService->isConnected()) {
            return back()->with('error', 'Failed to connect to router');
        }

        $result = $this->mikrotikService->kickAllUsers();
        $this->mikrotikService->disconnect($router->ip_address);

        if ($result !== false) {
            return back()->with('success', "Hotspot cleanup complete: {$result['active']} sessions, {$result['cookies']} cookies and {$result['hosts']} hosts removed. Registered users were kept.");
        }

        return back()->with('error', 'Failed to disconnect users');
    }

    public function execCommand(Request $request, $id)
    {
        $request->validate([
            'command' => 'required|string',
        ]);

        $router = Router::findOrFail($id);

        $this->mikrotikService->connect($router);
        if (! $this->mikrotikService->isConnected()) {
            return back()->with('error', 'Failed to connect to router');
        }

        $command = trim($request->command);
        $parts = preg_split('/\s+/', $command, 2);
        $cmd = $parts[0];
        $paramStr = $parts[1] ?? '';

        $attributes = [];
        if ($paramStr) {
            $params = explode(' ', $paramStr);
            foreach ($params as $param) {
                if (str_starts_with($param, '=')) {
                    $attributes[] = $param;
                }
            }
        }

        $result = $this->mikrotikService->sendCommand($cmd, $attributes);
        $this->mikrotikService->disconnect($router->ip_address);

        if ($result === false) {
            return back()->with('error', 'Command execution failed');
        }

        return back()->with(['command_result' => $result, 'success' => 'Command executed']);
    }

    public function sync(Request $request, $id)
    {
        $router = Router::findOrFail($id);
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();

        $servers = [];
        $profiles = [];
        $users = [];
        $connected = false;
        $error = null;
        $selectedProfile = $request->input('profile');
        $selectedServer = $request->input('server', $router->hotspot_server);
        $existingServers = $router->hotspotServers()->pluck('name')->all();
        $existingPackages = $router->packages()->pluck('name')->all();
        $existingClients = $router->clients()->pluck('username')->all();

        if ($selectedProfile && $router->auth_mode === 'api') {
            try {
                $this->mikrotikService->connect($router);
                if ($this->mikrotikService->isConnected()) {
                    $users = $selectedServer
                        ? $this->mikrotikService->getHotspotUsersByServerAndProfile($selectedServer, $selectedProfile)
                        : ($selectedProfile === '__all__'
                            ? $this->mikrotikService->getHotspotUsers()
                            : $this->mikrotikService->getHotspotUsersByProfile($selectedProfile));
                    $users = is_array($users) ? $users : [];
                    $connected = true;
                }
                $this->mikrotikService->disconnect($router->ip_address);
            } catch (\Exception $e) {
                $this->mikrotikService->disconnect($router->ip_address);
                $error = $e->getMessage();
            }
        }

        return view('admin.routers.sync', compact(
            'router',
            'routers',
            'servers',
            'profiles',
            'users',
            'connected',
            'error',
            'selectedProfile',
            'selectedServer',
            'existingServers',
            'existingPackages',
            'existingClients'
        ));
    }

    public function syncFetchData(Request $request, $id)
    {
        $router = Router::findOrFail($id);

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
            $this->mikrotikService->disconnect($router->ip_address);

            $users = [];
            $selectedProfile = $request->input('profile');

            if ($selectedProfile) {
                try {
                    $this->mikrotikService->connect($router);
                    if ($this->mikrotikService->isConnected()) {
                        $users = $this->mikrotikService->getHotspotUsersByProfile($selectedProfile);
                        $this->mikrotikService->disconnect($router->ip_address);
                    }
                } catch (\Exception $e) {
                    $this->mikrotikService->disconnect($router->ip_address);
                    $users = [];
                }
            }

            return response()->json([
                'success' => true,
                'servers' => is_array($servers) ? $servers : [],
                'profiles' => is_array($profiles) ? $profiles : [],
                'users' => is_array($users) ? $users : [],
            ]);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function syncServersStore(Request $request, $id)
    {
        $router = Router::findOrFail($id);

        $request->validate([
            'servers' => 'required|array|min:1',
            'servers.*' => 'string|max:255',
        ]);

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

            $defaultServer = $request->input('servers')[0];
            $router->update(['hotspot_server' => $defaultServer, 'last_sync' => now()]);

            return back()->with('success', "Synced {$synced} hotspot servers. Default server set to '{$defaultServer}'.");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Server sync failed: '.$e->getMessage());
        }
    }

    public function syncPackagesStore(Request $request, $id)
    {
        $router = Router::findOrFail($id);

        $request->validate([
            'profiles' => 'required|array|min:1',
            'profiles.*' => 'string|max:255',
        ]);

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

            return back()->with('success', "Synced {$synced} profiles as packages from MikroTik");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Package sync failed: '.$e->getMessage());
        }
    }

    public function syncClientsStore(Request $request, $id)
    {
        $router = Router::findOrFail($id);

        $request->validate([
            'users' => 'required|array|min:1',
            'users.*' => 'string|max:255',
            'profile' => 'required|string|max:255',
            'server' => 'nullable|string|max:255',
        ]);

        $selected = array_flip($request->input('users'));
        $profile = $request->input('profile');
        $server = $request->input('server');

        try {
            $this->mikrotikService->connect($router);

            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $live = $server
                ? $this->mikrotikService->getHotspotUsersByServerAndProfile($server, $profile)
                : ($profile === '__all__'
                    ? $this->mikrotikService->getHotspotUsers()
                    : $this->mikrotikService->getHotspotUsersByProfile($profile));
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

                $userProfile = $user['profile'] ?? ($profile === '__all__' ? null : $profile);
                $package = Package::where('router_id', $router->id)
                    ->where('user_profile', $userProfile)
                    ->first();
                $isActive = ! (isset($user['disabled']) && $user['disabled'] === 'true');

                Client::create([
                    'router_id' => $router->id,
                    'username' => $username,
                    'password' => $user['password'] ?? '',
                    'full_name' => $username,
                    'status' => $isActive ? 'active' : 'inactive',
                    'registered_by' => 'admin',
                    'speed_profile' => $userProfile,
                    'hotspot_server' => $user['server'] ?? $server,
                    'package_id' => $package?->id,
                    'is_active' => $isActive,
                    'mikrotik_bound' => true,
                ]);
                $synced++;
            }

            $router->update(['last_sync' => now()]);

            $message = "Synced {$synced} users from MikroTik";
            if ($skipped > 0) {
                $message .= ", skipped {$skipped} existing";
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Client sync failed: '.$e->getMessage());
        }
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
