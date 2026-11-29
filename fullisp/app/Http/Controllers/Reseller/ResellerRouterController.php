<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\MikroTikService;

class ResellerRouterController extends Controller
{
    public function __construct(private MikroTikService $mikrotikService) {}

    public function index()
    {
        $reseller = auth('reseller')->user();
        $ids = $reseller->allowedRouterIds();
        $routers = Router::where('admin_id', $reseller->admin_id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->withCount('hotspotServers')
            ->latest()
            ->get();

        return view('reseller.routers.index', compact('routers'));
    }

    public function show($id)
    {
        $reseller = auth('reseller')->user();
        $ids = $reseller->allowedRouterIds();
        $router = Router::where('admin_id', $reseller->admin_id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->findOrFail($id);

        return view('reseller.routers.show', compact('router'));
    }

    public function checkConnection($id)
    {
        $reseller = auth('reseller')->user();
        $ids = $reseller->allowedRouterIds();
        $router = Router::where('admin_id', $reseller->admin_id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->findOrFail($id);

        try {
            if ($connected && $this->mikrotikService->isConnected()) {
                $identity = $this->mikrotikService->getSystemIdentity();
                $this->mikrotikService->disconnect($router->ip_address);
                $router->update(['status' => 'online', 'last_sync' => now()]);

                return response()->json([
                    'success' => true,
                    'message' => "Connected to {$router->name}",
                    'identity' => $identity,
                ]);
            }
            $router->update(['status' => 'offline']);

            return response()->json(['success' => false, 'message' => 'Failed to connect']);
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);
            $router->update(['status' => 'offline']);

            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function kickAll($id)
    {
        $reseller = auth('reseller')->user();
        $ids = $reseller->allowedRouterIds();
        $router = Router::where('admin_id', $reseller->admin_id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->findOrFail($id);

        try {
            if (! $this->mikrotikService->isConnected()) {
                return back()->with('error', 'Failed to connect to router');
            }

            $result = $this->mikrotikService->kickAllUsers();
            $this->mikrotikService->disconnect($router->ip_address);

            if ($result === false) {
                return back()->with('error', 'Failed to clean hotspot sessions');
            }

            return back()->with('success', "Hotspot cleanup complete on {$router->name}: {$result['active']} sessions, {$result['cookies']} cookies and {$result['hosts']} hosts removed.");
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($router->ip_address);

            return back()->with('error', 'Failed: '.$e->getMessage());
        }
    }
}
