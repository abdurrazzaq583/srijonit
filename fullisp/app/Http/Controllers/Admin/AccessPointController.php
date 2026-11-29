<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessPoint;
use App\Models\Reseller;
use App\Models\Router;
use App\Services\AccessPointConnector;
use App\Services\AccessPointDiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccessPointController extends Controller
{
    private AccessPointDiscoveryService $discoveryService;

    private AccessPointConnector $connector;

    public function __construct(
        AccessPointDiscoveryService $discoveryService,
        AccessPointConnector $connector
    ) {
        $this->discoveryService = $discoveryService;
        $this->connector = $connector;
    }

    public function index(Request $request)
    {
        $query = AccessPoint::with(['router', 'reseller:id,full_name']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%')
                    ->orWhere('mac_address', 'like', '%'.$search.'%')
                    ->orWhere('zone', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status')) {
            $request->input('status') === 'up'
                ? $query->where('status', 'online')
                : $query->where('status', '!=', 'online');
        }

        $accessPoints = $query->latest()->get();

        return view('admin.access-points.index', compact('accessPoints'));
    }

    public function create()
    {
        $routers = Router::latest()->pluck('name', 'id');
        $resellers = Reseller::orderBy('full_name')->get(['id', 'full_name', 'username']);

        return view('admin.access-points.create', compact('routers', 'resellers'));
    }

    private function validatedData(Request $request, ?AccessPoint $accessPoint = null): array
    {
        $connectionType = $request->input('connection_type', 'ssh');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'reseller_id' => ['nullable', 'exists:resellers,id'],
            'server_name' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['required', 'ip'],
            'remote_host' => ['nullable', 'string', 'max:255'],
            'remote_port' => ['nullable', 'string', 'max:10'],
            'onu_mac' => ['nullable', 'string', 'max:32'],
            'onu_power' => ['nullable', 'string', 'max:32'],
            'check_interval_min' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'port_forward' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:online,offline,maintenance'],
            'location' => ['nullable', 'string', 'max:255'],
            'mac_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'connection_type' => ['required', 'in:ssh,mikrotik_api,snmp,ping'],
        ];

        if (in_array($connectionType, ['ssh', 'mikrotik_api'], true)) {
            $rules['ssh_port'] = ['nullable', 'integer', 'min:1', 'max:65535'];
            $rules['api_port'] = ['nullable', 'integer', 'min:1', 'max:65535'];
            $rules['username'] = ['required', 'string', 'max:255'];
            $rules['password'] = ['nullable', 'string', 'max:255'];
            if ($request->isMethod('post')) {
                $rules['password'][0] = 'required';
            }
        } elseif ($connectionType === 'snmp') {
            $rules['snmp_community'] = ['nullable', 'string', 'max:255'];
        }

        $data = $request->validate($rules);

        if (isset($data['connection_type'])) {
            $data['ssh_port'] = $data['ssh_port'] ?? (($data['connection_type'] === 'ssh') ? '22' : null);
            $data['api_port'] = $data['api_port'] ?? (($data['connection_type'] === 'mikrotik_api') ? '8728' : null);
        }

        $data['port_forward'] = $request->boolean('port_forward');
        $data['remote_host'] = $data['remote_host'] ?? 'server1.tnrsoft.com';
        $data['remote_port'] = $data['remote_port'] ?? '80';

        return $data;
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $data['status'] = $data['status'] ?? 'offline';
        $data['last_status_change'] = now();

        $accessPoint = AccessPoint::create($data);

        return redirect()
            ->route('admin.access-points.index')
            ->with('success', 'Access point "'.$accessPoint->name.'" added.');
    }

    public function show($id)
    {
        $accessPoint = AccessPoint::with('router')->findOrFail($id);

        return view('admin.access-points.show', compact('accessPoint'));
    }

    public function edit($id)
    {
        $accessPoint = AccessPoint::findOrFail($id);
        $routers = Router::latest()->pluck('name', 'id');
        $resellers = Reseller::orderBy('full_name')->get(['id', 'full_name', 'username']);

        return view('admin.access-points.edit', compact('accessPoint', 'routers', 'resellers'));
    }

    public function update(Request $request, $id)
    {
        $accessPoint = AccessPoint::findOrFail($id);

        $data = $this->validatedData($request, $accessPoint);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if (isset($data['status']) && $data['status'] !== $accessPoint->status) {
            $data['last_status_change'] = now();
        }

        $accessPoint->update($data);

        return redirect()
            ->route('admin.access-points.index')
            ->with('success', 'Access point "'.$accessPoint->name.'" updated.');
    }

    public function destroy($id)
    {
        $accessPoint = AccessPoint::findOrFail($id);
        $accessPoint->delete();

        return redirect()
            ->route('admin.access-points.index')
            ->with('success', 'Access point deleted.');
    }

    public function checkConnection($id): JsonResponse
    {
        $accessPoint = AccessPoint::findOrFail($id);

        $result = $this->connector->check($accessPoint);

        $accessPoint->update([
            'status' => $result['online'] ? 'online' : 'offline',
            'last_checked_at' => now(),
            'system_info' => $result['online'] ? $result['system_info'] : $accessPoint->system_info,
        ]);

        return response()->json([
            'success' => $result['online'],
            'message' => $result['message'],
            'info' => $result['system_info'],
        ]);
    }

    public function reboot($id): JsonResponse
    {
        $accessPoint = AccessPoint::findOrFail($id);

        $result = $this->connector->reboot($accessPoint);

        if ($result['success']) {
            $accessPoint->update(['status' => 'maintenance']);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'],
        ]);
    }

    public function discover()
    {
        $routers = Router::where('auth_mode', 'api')->latest()->pluck('name', 'id');
        $existing = AccessPoint::pluck('ip_address', 'ip_address')->all();

        return view('admin.access-points.discover', compact('routers', 'existing'));
    }

    public function discoverCapsman(Request $request): JsonResponse
    {
        $request->validate(['router_id' => ['required', 'exists:routers,id']]);

        $router = Router::findOrFail($request->router_id);

        try {
            $result = $this->discoveryService->discoverFromRouter($router);

            return response()->json([
                'success' => true,
                'devices' => $result['devices'],
                'sources' => $result['sources'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function discoverScan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subnet' => ['required', 'string', 'max:64'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'timeout' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        try {
            $devices = $this->discoveryService->scanSubnet(
                $data['subnet'],
                (int) ($data['port'] ?? 22),
                (int) ($data['timeout'] ?? 1)
            );

            return response()->json([
                'success' => true,
                'devices' => $devices,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function discoverVerify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ip_address' => ['required', 'ip'],
            'ssh_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->discoveryService->verifyCredentials(
            $data['ip_address'],
            (int) ($data['ssh_port'] ?? 22),
            $data['username'],
            $data['password'] ?? ''
        );

        return response()->json([
            'success' => $result['connected'],
            'message' => $result['connected']
                ? 'SSH login successful'
                : 'SSH login failed. Check credentials.',
            'system_info' => $result['system_info'],
        ]);
    }

    public function importDiscovered(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.ip' => ['required', 'ip'],
            'items.*.model' => ['nullable', 'string', 'max:255'],
            'items.*.mac' => ['nullable', 'string', 'max:255'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        $created = 0;
        $skipped = 0;
        $existingIps = AccessPoint::pluck('ip_address')->all();

        foreach ($data['items'] as $item) {
            if (in_array($item['ip'], $existingIps, true)) {
                $skipped++;

                continue;
            }

            AccessPoint::create([
                'name' => $item['name'],
                'ip_address' => $item['ip'],
                'ssh_port' => '22',
                'username' => $data['username'] ?? null,
                'password' => $data['password'] ?? null,
                'model' => $item['model'] ?? null,
                'mac_address' => $item['mac'] ?? null,
                'router_id' => $data['router_id'] ?? null,
                'status' => 'offline',
            ]);

            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => "Imported {$created} access point(s). Skipped {$skipped} duplicate(s).",
        ]);
    }
}
