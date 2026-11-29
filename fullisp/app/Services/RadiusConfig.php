<?php

namespace App\Services;

use App\Models\SuperSetting;

/**
 * Resolves RADIUS settings from two places.
 *
 * A single-server install configures RADIUS through `.env`, but the platform is
 * also multi-tenant and the Super Admin already maintains `radius_host`,
 * `radius_secret` and `radius_shared_secret` from the admin UI. Reading only
 * `.env` would silently ignore whatever the Super Admin has saved there, so the
 * database wins when it has a value and the environment is the fallback.
 */
class RadiusConfig
{
    /**
     * config/radius.php key => Super Admin setting names, most specific first.
     *
     * Both `radius_secret` and `radius_shared_secret` exist historically, so
     * both are consulted rather than picking one and ignoring the other.
     */
    private const OVERRIDES = [
        'server' => ['radius_host'],
        'secret' => ['radius_shared_secret', 'radius_secret'],
    ];

    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        foreach (self::OVERRIDES[$key] ?? [] as $settingKey) {
            $value = self::fromDatabase($settingKey);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return config('radius.'.$key, $default);
    }

    private static function fromDatabase(string $settingKey): ?string
    {
        if (self::$cache === null) {
            self::$cache = self::load();
        }

        return self::$cache[$settingKey] ?? null;
    }

    private static function load(): array
    {
        try {
            return SuperSetting::getGroup('system');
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
