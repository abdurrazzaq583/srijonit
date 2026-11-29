<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePlanSelected
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');

        if ($admin && ! $admin->hasSelectedPlan() && ! $request->routeIs('admin.plan.*', 'admin.logout')) {
            return redirect()->route('admin.plan.select')
                ->with('warning', 'Choose a package for your panel to continue.');
        }

        return $next($request);
    }
}
