<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMikrotikEvent;
use App\Models\Router;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MikrotikPushController extends Controller
{
    public function callback(Request $request): JsonResponse
    {
        $secret = $request->input('secret');
        if (! $secret || $secret !== config('mikrotik.push_secret')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $router = null;

        if ($request->filled('router_id')) {
            $router = Router::withoutGlobalScopes()->find($request->integer('router_id'));
        }

        if (! $router) {
            $callerIp = $request->ip();
            $router = Router::withoutGlobalScopes()
                ->where('ip_address', $callerIp)
                ->first();
        }

        if (! $router) {
            return response()->json(['error' => 'IP not whitelisted'], 403);
        }

        $data = $request->validate([
            'username' => 'nullable|string|max:100',
            'ip' => 'nullable|ip',
            'mac' => 'nullable|string|max:20',
            'event' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:20',
        ]);

        ProcessMikrotikEvent::dispatch($data, $router->id, $router->user_id);

        return response()->json(['status' => 'saved'], 200);
    }
}
