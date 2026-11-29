<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\AccessPoint;
use App\Models\Reseller;
use App\Models\Router;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Access Point / Device Watcher imported from the hotspot reseller prototype
 * and merged with the existing AccessPoint + discovery backend.
 */
class ResellerAccessPointController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        $query = AccessPoint::query()
            ->where('admin_id', $reseller->admin_id)
            ->whereIn('reseller_id', $branchIds)
            ->with(['reseller:id,full_name,parent_id', 'router:id,name']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%')
                    ->orWhere('mac_address', 'like', '%'.$search.'%')
                    ->orWhere('onu_mac', 'like', '%'.$search.'%')
                    ->orWhere('zone', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status')) {
            $request->input('status') === 'up'
                ? $query->where('status', 'online')
                : $query->where('status', '!=', 'online');
        }

        $limit = (int) $request->input('limit', 25);
        $limit = in_array($limit, [15, 25, 50, 100], true) ? $limit : 25;

        $accessPoints = $query->orderByDesc('id')->limit($limit)->get();

        $counts = [
            'up' => AccessPoint::where('admin_id', $reseller->admin_id)
                ->whereIn('reseller_id', $branchIds)->where('status', 'online')->count(),
            'down' => AccessPoint::where('admin_id', $reseller->admin_id)
                ->whereIn('reseller_id', $branchIds)->where('status', '!=', 'online')->count(),
        ];

        $owners = collect($reseller->branch())
            ->map(fn (Reseller $r) => ['id' => $r->id, 'name' => $r->full_name, 'tier' => $r->tierLabel()])
            ->values();

        $routers = Router::where('admin_id', $reseller->admin_id)
            ->when($reseller->allowedRouterIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('reseller.access-points.index', compact('reseller', 'accessPoints', 'counts', 'owners', 'routers'));
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $data = $this->validated($request, $reseller);
        $data['admin_id'] = $reseller->admin_id;
        $data['status'] = $request->input('status', 'online') === 'online' ? 'online' : 'offline';
        $data['last_status_change'] = now();
        $data['last_checked_at'] = now();

        $accessPoint = AccessPoint::create($data);

        return back()->with('success', 'Access Point "'.$accessPoint->name.'" ('.$accessPoint->ip_address.') added.');
    }

    public function update(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $accessPoint = $this->visibleAccessPoint($reseller, (int) $id);

        $data = $this->validated($request, $reseller);

        $newStatus = $request->input('status', $accessPoint->isOnline() ? 'online' : 'offline') === 'online' ? 'online' : 'offline';
        if ($newStatus !== $accessPoint->status) {
            $data['last_status_change'] = now();
        }
        $data['status'] = $newStatus;

        $accessPoint->update($data);

        return back()->with('success', 'Access Point "'.$accessPoint->name.'" updated.');
    }

    public function destroy($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $accessPoint = $this->visibleAccessPoint($reseller, (int) $id);

        $name = $accessPoint->name;
        $accessPoint->delete();

        return back()->with('success', 'Access Point "'.$name.'" deleted.');
    }

    public function toggle($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $accessPoint = $this->visibleAccessPoint($reseller, (int) $id);

        $online = $this->probe($accessPoint);
        $accessPoint->update([
            'status' => $online ? 'online' : 'offline',
            'last_checked_at' => now(),
            'last_status_change' => $accessPoint->status !== ($online ? 'online' : 'offline') ? now() : $accessPoint->last_status_change,
        ]);

        return back()->with('success', $accessPoint->name.' is now '.($online ? 'Up (reachable)' : 'Down (unreachable)').'.');
    }

    public function pingAll()
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        $accessPoints = AccessPoint::where('admin_id', $reseller->admin_id)
            ->whereIn('reseller_id', $branchIds)
            ->get();

        $online = 0;
        foreach ($accessPoints as $accessPoint) {
            $isUp = $this->probe($accessPoint);
            $online += $isUp ? 1 : 0;

            $accessPoint->update([
                'status' => $isUp ? 'online' : 'offline',
                'last_checked_at' => now(),
                'last_status_change' => $accessPoint->status !== ($isUp ? 'online' : 'offline') ? now() : $accessPoint->last_status_change,
            ]);
        }

        return back()->with(
            'success',
            'Ping sweep finished: '.$online.' up / '.($accessPoints->count() - $online).' down ('.$accessPoints->count().' devices).'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Reseller $reseller): array
    {
        $ownerIds = collect($reseller->branch())->pluck('id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'reseller_id' => ['required', 'integer', 'in:'.implode(',', $ownerIds)],
            'router_id' => ['nullable', 'integer', 'exists:routers,id'],
            'server_name' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:60'],
            'ip_address' => ['required', 'ip'],
            'remote_host' => ['nullable', 'string', 'max:255'],
            'remote_port' => ['nullable', 'string', 'max:10'],
            'mac_address' => ['nullable', 'string', 'max:32'],
            'onu_mac' => ['nullable', 'string', 'max:32'],
            'onu_power' => ['nullable', 'string', 'max:32'],
            'check_interval_min' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'port_forward' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['mac_address'] = ! empty($data['mac_address']) ? strtoupper($data['mac_address']) : null;
        $data['onu_mac'] = ! empty($data['onu_mac']) ? strtoupper($data['onu_mac']) : null;
        $data['remote_host'] = $data['remote_host'] ?? 'server1.tnrsoft.com';
        $data['remote_port'] = $data['remote_port'] ?? '80';
        $data['check_interval_min'] = (int) ($data['check_interval_min'] ?? 10);
        $data['port_forward'] = $request->boolean('port_forward');
        $data['location'] = $data['zone'] ?? null;

        if (! empty($data['router_id'])) {
            $router = Router::where('admin_id', $reseller->admin_id)->find($data['router_id']);
            if (! $router) {
                abort(403, 'Invalid router.');
            }
        }

        return $data;
    }

    private function visibleAccessPoint(Reseller $reseller, int $id): AccessPoint
    {
        $branchIds = collect($reseller->branch())->pluck('id')->all();

        return AccessPoint::where('admin_id', $reseller->admin_id)
            ->whereIn('reseller_id', $branchIds)
            ->findOrFail($id);
    }

    /**
     * Lightweight reachability probe (TCP connect with a short timeout).
     */
    private function probe(AccessPoint $accessPoint): bool
    {
        $host = $accessPoint->ip_address;
        $port = (int) ($accessPoint->remote_port ?: 80);
        $port = $port > 0 ? $port : 80;

        $handle = @fsockopen($host, $port, $errno, $errstr, 1.5);

        if (is_resource($handle)) {
            fclose($handle);

            return true;
        }

        return false;
    }
}
