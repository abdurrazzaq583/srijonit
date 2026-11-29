<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the machine-facing AI endpoints with a shared token.
 *
 * These routes return live subscriber and router state, so an open endpoint
 * would let anyone read customer data. A bearer token keeps them usable from
 * scripts and routers, which have no admin session to authenticate with.
 */
class VerifyAiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('ai.api_token');

        if ($expected === '') {
            return response()->json([
                'error' => 'This endpoint is disabled because AI_API_TOKEN is not configured.',
            ], 503);
        }

        $provided = (string) ($request->bearerToken() ?? $request->header('X-AI-Token', ''));

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
