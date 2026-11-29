<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureResellerAction
{
    public function handle(Request $request, Closure $next, string $module, string $action): Response
    {
        $reseller = $request->user('reseller');

        if ($reseller && ! $reseller->canAction($module, $action)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You are not allowed to perform this action.'], 403);
            }

            return redirect()->route('reseller.dashboard')->with('error', 'You are not allowed to perform this action.');
        }

        return $next($request);
    }
}
