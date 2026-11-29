<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\Auth;

/**
 * Which way each side of the platform talks to MikroTik - straight API, or
 * through FreeRADIUS.
 *
 * Both values are granted per-ISP by the Super Admin and live inside the
 * admin's `permissions` JSON. An ISP admin has no way to change them, so
 * every consumer reads them from here rather than from the session.
 *
 * The fallbacks here matter for CLI work (scheduled commands, on-demand RADIUS
 * provisioning) where there is no authenticated admin in the guard.
 */
class ConnectionMode
{
    public const API = 'api';

    public const RADIUS = 'radius';

    public static function hotspot(): string
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin
            ? $admin->grantedHotspotMode()
            : self::RADIUS;
    }

    public static function pppoe(): string
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin
            ? $admin->grantedPppoeMode()
            : self::API;
    }

    public static function staticIp(): string
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin
            ? $admin->grantedStaticMode()
            : self::API;
    }

    public static function hotspotIsRadius(): bool
    {
        return self::hotspot() === self::RADIUS;
    }

    public static function pppoeIsRadius(): bool
    {
        return self::pppoe() === self::RADIUS;
    }

    public static function staticIpIsRadius(): bool
    {
        return self::staticIp() === self::RADIUS;
    }
}
