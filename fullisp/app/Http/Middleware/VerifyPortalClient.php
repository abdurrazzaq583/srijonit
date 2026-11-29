<?php

namespace App\Http\Middleware;

use App\Services\PortalTokenService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates one hotspot customer for the app's self-care endpoints.
 *
 * The token is issued by login / register / voucher redemption and is
 * verified statelessly by PortalTokenService. The shared router key still
 * guards the route group itself (hotspot.token), so this only adds the
 * per-customer scope on top.
 */
class VerifyPortalClient
{
    public function __construct(private PortalTokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        $header = $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ')
            ? trim(substr($header, 7))
            : (string) ($request->input('portal_token') ?: $request->header('X-Portal-Token', ''));

        $client = $this->tokens->verify($token);
        if (! $client) {
            return response()->json([
                'ok' => false,
                'message' => 'Session expired. Login again.',
                'code' => 'unauthorized',
            ], 401);
        }

        $request->attributes->set('portal_client', $client);

        return $next($request);
    }
}
