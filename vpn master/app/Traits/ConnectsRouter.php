<?php

namespace App\Traits;

use App\Models\VpnSetting;
use App\Services\RouterosService;

trait ConnectsRouter
{
    protected function settings(): array
    {
        return [
            'host' => VpnSetting::getValue('server_host', ''),
            'port' => VpnSetting::getValue('server_port', '8728'),
            'user' => VpnSetting::getValue('server_user', 'admin'),
            'password' => VpnSetting::getValue('server_password', ''),
        ];
    }

    protected function hasSettings(): bool
    {
        $s = $this->settings();

        return $s['host'] !== '';
    }

    /**
     * @return array{0: RouterosService|null, 1: ?string} [service, error]
     */
    protected function router(?array $settings = null): array
    {
        $settings ??= $this->settings();
        if ($settings['host'] === '') {
            return [null, 'VPN server is not configured yet. Go to Settings first.'];
        }
        $svc = new RouterosService;
        if (! $svc->connect($settings['host'], (int) $settings['port'], $settings['user'], $settings['password'])) {
            return [null, 'Could not connect to ' . $settings['host'] . ' (check host/port/user/pass).'];
        }

        return [$svc, null];
    }
}