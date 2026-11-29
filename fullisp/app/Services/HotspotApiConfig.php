<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Resolves the Hotspot HTTP API settings from two places.
 *
 * `.env` is the deploy-time default, but the admin needs to enable the module
 * and rotate the router key without shell access, so a saved setting wins and
 * the environment is the fallback - the same precedence RadiusConfig uses.
 */
class HotspotApiConfig
{
    private const GROUP = 'hotspot_api';

    private static ?array $cache = null;

    public static function enabled(): bool
    {
        $value = self::fromDatabase('hotspot_api_enabled');

        if ($value !== null && $value !== '') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('hotspot.enabled', true);
    }

    public static function token(): string
    {
        $value = self::fromDatabase('hotspot_api_token');

        if ($value !== null && $value !== '') {
            return (string) $value;
        }

        return (string) config('hotspot.token', '');
    }

    /**
     * auto | radius | api
     */
    public static function mode(): string
    {
        $value = self::fromDatabase('hotspot_api_mode');

        if (in_array($value, ['auto', 'radius', 'api'], true)) {
            return (string) $value;
        }

        $configured = (string) config('hotspot.mode', 'auto');

        return in_array($configured, ['auto', 'radius', 'api'], true) ? $configured : 'auto';
    }

    public static function endpoint(): string
    {
        return url('/api/hotspot/auth');
    }

    private static function fromDatabase(string $key): ?string
    {
        if (self::$cache === null) {
            self::$cache = self::load();
        }

        return self::$cache[$key] ?? null;
    }

    private static function load(): array
    {
        try {
            return Setting::getGroup(self::GROUP);
        } catch (\Throwable) {
            // No database yet (installing, or a console command before migrate).
            return [];
        }
    }

    /**
     * Forget the memoised settings so a value saved mid-request takes effect.
     */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
