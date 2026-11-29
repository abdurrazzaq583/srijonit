<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the endpoint FreeRADIUS calls to ask billing whether a username may
 * be created in RADIUS at login time.
 *
 * The daemon has no session and the call arrives once per unknown login, so it
 * authenticates with a shared token rather than a cookie. Without a token the
 * endpoint is a credential factory for anyone who can reach it, so an
 * unconfigured secret disables the route instead of accepting everybody.
 */
class VerifyRadiusToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('radius.authorize_token');

        if ($expected === '') {
            return response('no', 503, ['Content-Type' => 'text/plain']);
        }

        $provided = (string) ($request->query('token', '') ?: $request->header('X-Radius-Token', ''));

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response('no', 401, ['Content-Type' => 'text/plain']);
        }

        return $next($request);
    }
}
