<?php

namespace App\Http\Middleware;

use App\Services\SaasService;
use Closure;
use Illuminate\Http\Request;

class CheckSubscription
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return $next($request);
        }

        $saas = app(SaasService::class);

        // Not yet approved / configured -> nothing usable until the Super Admin
        // approves the account and assigns a billing start date.
        if (! $admin->approved || ! $admin->billing_start_date) {
            if (! $this->isAllowed($request)) {
                return redirect()->route('admin.subscription');
            }

            return $next($request);
        }

        $state = $saas->billingState($admin);

        view()->share('_billingState', $state);

        if ($state['locked']) {
            if (! $this->isAllowed($request)) {
                return redirect()->route('admin.subscription');
            }
        }

        return $next($request);
    }

    private function isAllowed(Request $request): bool
    {
        $allowed = [
            'admin.subscription',
            'admin.subscription.pay',
            'admin.subscription.recharge',
            'admin.logout',
        ];

        foreach ($allowed as $name) {
            if ($request->routeIs($name)) {
                return true;
            }
        }

        return false;
    }
}
