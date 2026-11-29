<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the read-only monitoring API with LOG_API_TOKEN.
 *
 * The token is scoped to LOG_API_ADMIN_ID, so a leaked token can only read one
 * tenant's logs. Bearer auth is preferred; X-Log-Token is accepted for scripts
 * that cannot set an Authorization header.
 */
class VerifyLogApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('monitoring.api_token');
        $adminId = (int) config('monitoring.api_admin_id');

        if ($expected === '') {
            return response()->json([
                'error' => 'Monitoring API is disabled: set LOG_API_TOKEN in .env.',
            ], 503);
        }

        if ($adminId <= 0) {
            return response()->json([
                'error' => 'Monitoring API is disabled: set LOG_API_ADMIN_ID in .env.',
            ], 503);
        }

        $provided = (string) ($request->bearerToken() ?? $request->header('X-Log-Token', ''));

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        // Controllers read this instead of trusting a query parameter.
        $request->attributes->set('log_admin_id', $adminId);

        return $next($request);
    }
}
