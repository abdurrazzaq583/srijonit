<?php

namespace App\Services;

use App\Models\Router;

class MikrotikAutomationService
{
    private MikroTikService $mt;

    public function __construct()
    {
        $this->mt = new MikroTikService;
    }

    public function provision(Router $router, string $callbackUrl, string $secretKey, string $logServerHost, int $syslogPort = 514): array
    {
        if (! $this->mt->connect($router->ip_address, $router->username, $router->password, $router->api_port)) {
            return ['success' => false, 'message' => 'Could not connect to router.'];
        }

        $results = [];
        $results['routeros_version'] = $this->mt->getRouterOsVersion();
        $results['syslog'] = $this->mt->configureRemoteSyslog($logServerHost, $syslogPort);
        $results['scripts'] = $this->injectPushScripts($callbackUrl, $secretKey);
        $results['profiles'] = $this->linkToPppProfiles();

        $this->mt->disconnect();

        return ['success' => true, 'results' => $results];
    }

    private function injectPushScripts(string $callbackUrl, string $secretKey): array
    {
        return [
            'up' => $this->replaceScript(
                'SendPushToISPUp',
                $this->buildPushScript($callbackUrl, $secretKey, 'pppoe-up', 'online')
            ),
            'down' => $this->replaceScript(
                'SendPushToISPDown',
                $this->buildPushScript($callbackUrl, $secretKey, 'pppoe-down', 'offline')
            ),
        ];
    }

    private function buildPushScript(string $callbackUrl, string $secretKey, string $event, string $status): string
    {
        return ':local username $"user"'."\n"
            .':local ip $"remote-address"'."\n"
            .':local mac $"caller-id"'."\n"
            .':local secret "'.$secretKey.'"'."\n"
            .':local url "'.$callbackUrl.'"'."\n"
            .'/tool fetch http-method=post url=$url '
            .'http-header-field="Content-Type: application/x-www-form-urlencoded" '
            .'http-data=("secret=" . $secret . "&username=" . $username . "&ip=" . $ip . "&mac=" . $mac . "&event='.$event.'&status='.$status.'") '
            .'output=none as-value';
    }

    private function replaceScript(string $name, string $source): string
    {
        $existing = $this->mt->comm('/system/script/print', ['?name' => $name]) ?: [];
        foreach ($existing as $script) {
            if (! empty($script['.id'])) {
                $this->mt->comm('/system/script/remove', ['.id' => $script['.id']]);
            }
        }

        $result = $this->mt->comm('/system/script/add', [
            'name' => $name,
            'source' => $source,
        ]);

        return $result !== false ? 'injected' : 'failed';
    }

    private function linkToPppProfiles(): array
    {
        $profiles = $this->mt->comm('/ppp/profile/print') ?: [];
        $results = [];

        foreach ($profiles as $profile) {
            $id = $profile['.id'] ?? null;
            if (! $id) {
                continue;
            }

            $result = $this->mt->comm('/ppp/profile/set', [
                '.id' => $id,
                'on-up' => '/system script run SendPushToISPUp',
                'on-down' => '/system script run SendPushToISPDown',
            ]);

            $results[] = ($profile['name'] ?? '?').': '.($result !== false ? 'linked' : 'failed');
        }

        return $results;
    }
}
