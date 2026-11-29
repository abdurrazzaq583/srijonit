<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin audit trail.
 *
 * Writes one row per state-changing admin request into the existing
 * activity_logs table (ActivityLog model). GET requests are skipped so page
 * views do not drown the trail; sensitive form fields are masked before the
 * payload keys are recorded.
 */
class AuditAdminActivity
{
    private const MASKED = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'token', 'secret', 'api_key', 'api_token', 'pin', 'otp', 'radius_secret',
        'push_secret', 'private_key', 'access_token', 'refresh_token',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        $admin = $request->user('admin');

        if (! $admin) {
            return $response;
        }

        try {
            DB::table('activity_logs')->insert([
                'user_id' => $admin->id,
                'user_type' => 'admin',
                'action' => $this->action($request),
                'description' => $this->description($request, $response->getStatusCode()),
                'ip_address' => $request->ip(),
                'metadata' => json_encode([
                    'method' => $request->method(),
                    'path' => '/'.ltrim($request->path(), '/'),
                    'route' => $request->route()?->getName(),
                    'status' => $response->getStatusCode(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                    'input' => $this->inputKeys($request),
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            // Auditing must never break the admin request it is watching.
        }

        return $response;
    }

    private function action(Request $request): string
    {
        $name = $request->route()?->getName();

        return mb_substr($name ?: $request->method().' /'.$request->path(), 0, 255);
    }

    private function description(Request $request, int $status): string
    {
        return sprintf('%s %s returned %d', $request->method(), '/'.ltrim($request->path(), '/'), $status);
    }

    /**
     * @return array<int, string>
     */
    private function inputKeys(Request $request): array
    {
        $keys = array_keys($request->except(['_token', '_method']));

        return array_values(array_map(
            fn ($key) => in_array(strtolower((string) $key), self::MASKED, true) ? $key.' (masked)' : (string) $key,
            $keys
        ));
    }
}
