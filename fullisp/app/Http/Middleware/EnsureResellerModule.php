<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureResellerModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $reseller = $request->user('reseller');

        if ($reseller && ! $reseller->canModule($module)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You do not have access to this module.'], 403);
            }

            return redirect()->route('reseller.dashboard')->with('error', 'You do not have access to this module.');
        }

        return $next($request);
    }
}
