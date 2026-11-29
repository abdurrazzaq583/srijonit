<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\HotspotApiService;
use App\Services\PortalTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The billing half of MikroTik "Login by HTTP".
 *
 * A router-side login page posts the client's username and password here.
 * Billing checks them, makes the credential usable on the router (RADIUS or the
 * local user list), and answers in whichever shape the caller asked for:
 *
 *   text      Auth=Accept / Auth=Reject  - easy to parse from a script
 *   json      {"auth":"accept", ...}     - for an app or a dashboard
 *   redirect  302 to the router's login  - for a browser login page
 *
 * The reply is deliberately not a session: the router still authenticates the
 * client itself, so this endpoint decides *whether* a login may proceed, and
 * the redirect hands the browser back to the router to complete it.
 */
class HotspotAuthController extends Controller
{
    public function __invoke(Request $request, HotspotApiService $service): Response|JsonResponse|RedirectResponse
    {
        $result = $service->authenticate($request->all());
        $format = strtolower((string) ($request->input('format') ?: config('hotspot.format', 'text')));

        return match ($format) {
            'json' => $this->asJson($result),
            'redirect' => $this->asRedirect($request, $result),
            default => $this->asText($result),
        };
    }

    /**
     * Read-only heartbeat for a username the router already authenticated.
     */
    public function status(Request $request, HotspotApiService $service): JsonResponse
    {
        return response()->json($service->status((string) $request->query('username', '')));
    }

    private function asText(array $result): Response
    {
        $lines = ['Auth='.($result['accept'] ? 'Accept' : 'Reject')];

        if (! $result['accept']) {
            $lines[] = 'Message='.$this->oneLine($result['message']);

            return $this->text($lines);
        }

        if (filled($result['username'])) {
            $lines[] = 'Username='.$this->oneLine($result['username']);
        }

        if (filled($result['password'])) {
            $lines[] = 'Password='.$this->oneLine($result['password']);
        }

        foreach ($result['reply'] as $attribute => $value) {
            $lines[] = $this->oneLine($attribute).'='.$this->oneLine((string) $value);
        }

        return $this->text($lines);
    }

    private function asJson(array $result): JsonResponse
    {
        // One login gives the app both the hotspot session and a signed token
        // for the self-care endpoints, so it never has to store a password.
        $portalToken = $result['client']
            ? app(PortalTokenService::class)->issue($result['client'])
            : '';

        return response()->json([
            'auth' => $result['accept'] ? 'accept' : 'reject',
            'message' => $result['message'],
            'username' => $result['username'],
            'password' => $result['password'],
            'portal_token' => $portalToken,
            'reply' => $result['reply'],
            'client' => $result['client'] ? [
                'username' => $result['client']->username,
                'full_name' => $result['client']->full_name,
                'status' => $result['client']->status,
                'expire_at' => $result['client']->expire_at?->toDateTimeString(),
                // Captured by HotspotApiService BEFORE this login rewrote it,
                // so the app can detect a bind-MAC change.
                'saved_mac' => $result['saved_mac'] ?? null,
                'package_name' => ($result['client']?->sellingPackage?->basePackage
                    ?? $result['client']?->package)?->name,
                'duration' => ($result['client']?->sellingPackage?->basePackage
                    ?? $result['client']?->package)?->getDurationText(),
            ] : null,
            'router' => $result['router'] ? [
                'name' => $result['router']->name,
                'ip_address' => $result['router']->ip_address,
            ] : null,
        ]);
    }

    /**
     * Hand the browser back to the router's own login URL with the credentials
     * (or the error) attached, which is how a custom login page completes the
     * login after billing has said yes.
     */
    private function asRedirect(Request $request, array $result): RedirectResponse|Response
    {
        $target = (string) (
            $request->input('link-login-only')
            ?: $request->input('link_login_only')
            ?: $request->input('link-login')
            ?: ''
        );

        if (! $this->isSafeRedirect($target, $request, $result['router'])) {
            // Nothing to hand off to, so fall back to the machine-readable
            // answer instead of redirecting to an attacker-supplied host.
            return $this->asText($result);
        }

        $query = [];

        if ($result['accept']) {
            $query['username'] = (string) $result['username'];
            $query['password'] = (string) $result['password'];

            $dst = $request->input('dst') ?: $request->input('link-orig');

            if (filled($dst)) {
                $query['dst'] = (string) $dst;
            }
        } else {
            $query['error'] = $result['message'];
        }

        $separator = str_contains($target, '?') ? '&' : '?';

        return redirect()->away($target.$separator.http_build_query($query));
    }

    /**
     * A hotspot hands the browser back to a LAN address, so the target is only
     * followed when it is the router itself, the billing host, a private /
     * loopback address, or a bare LAN hostname. The accepted password travels
     * in the query string, so a public host here would leak it to a third party
     * (a crafted `link-login-only` is otherwise a phishing redirect).
     */
    private function isSafeRedirect(string $url, Request $request, ?Router $router): bool
    {
        if ($url === '') {
            return false;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        $known = array_filter([
            strtolower(trim((string) $router?->ip_address, '[]')),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            strtolower($request->getHost()),
        ]);

        if (in_array($host, $known, true)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            // Private and reserved ranges are the router's own LAN; a public IP
            // is refused.
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        // A bare hostname (`router`, `hotspot1`) or a local-only TLD is a LAN
        // name; anything else is a public domain and is refused.
        return ! str_contains($host, '.')
            || (bool) preg_match('/\.(lan|local|home|internal|localhost)$/', $host);
    }

    private function text(array $lines): Response
    {
        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * A value placed on its own `Key=value` line must not be able to start a
     * new line, or a crafted password could forge reply attributes.
     */
    private function oneLine(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }
}
