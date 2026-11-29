<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module)
    {
        $admin = $request->user('admin');

        if ($admin && ! $admin->canModule($module)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You do not have access to this module.'], 403);
            }

            return redirect()->route('admin.dashboard')
                ->with('error', 'You do not have permission to access the '.ucfirst($module).' module.');
        }

        return $next($request);
    }
}
