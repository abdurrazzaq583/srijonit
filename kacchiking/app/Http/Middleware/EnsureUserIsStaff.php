<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        if (! $user->is_active) {
            auth()->logout();

            return redirect()->route('admin.login')
                ->with('error', 'Your account has been disabled.');
        }

        if (! $user->canAccessPanel()) {
            abort(403, 'You do not have access to the admin panel.');
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return $next($request);
    }
}