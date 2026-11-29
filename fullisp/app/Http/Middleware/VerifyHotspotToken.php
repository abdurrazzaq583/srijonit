<?php

namespace App\Http\Middleware;

use App\Services\HotspotApiConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the machine-facing hotspot authentication endpoint.
 *
 * A router's login page (or a custom captive portal) calls this endpoint with
 * the client's credentials, so it cannot use a browser session. It proves it is
 * the operator's router with a shared "router key" instead. The key is baked
 * into the login page and therefore visible to clients, so it identifies the
 * router rather than protecting customer data: without it the endpoint would be
 * an open credential-stuffing surface, and with an unconfigured key it stays
 * closed instead of accepting everybody.
 */
class VerifyHotspotToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! HotspotApiConfig::enabled()) {
            return $this->reject('Hotspot API is disabled', 503);
        }

        $expected = HotspotApiConfig::token();

        if ($expected === '') {
            return $this->reject('Hotspot API token is not configured', 503);
        }

        $provided = (string) (
            $request->input('token')
            ?: $request->query('token')
            ?: $request->header('X-Hotspot-Token', '')
        );

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return $this->reject('Invalid hotspot token', 401);
        }

        return $next($request);
    }

    private function reject(string $message, int $status = 200): Response
    {
        // Plain text so a shell/script on the router side can parse it without
        // a JSON parser, matching the success path's `Auth=...` shape.
        return response("Auth=Reject\nMessage={$message}", $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
