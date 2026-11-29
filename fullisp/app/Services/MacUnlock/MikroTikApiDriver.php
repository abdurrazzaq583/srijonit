<?php

namespace App\Services\MacUnlock;

use App\Models\Client;
use App\Services\MikroTikService;

class MikroTikApiDriver implements MacBindDriver
{
    public function __construct(private MikroTikService $mikrotikService) {}

    public function mode(): string
    {
        return 'api';
    }

    public function unbindAndBind(Client $client, string $newMac): array
    {
        $router = $client->router;

        if (! $router) {
            return ['success' => false, 'message' => 'No router is assigned to this account.'];
        }

        $this->mikrotikService->connect($router);

        if (! $this->mikrotikService->isConnected()) {
            return ['success' => false, 'message' => 'Unable to update your connection. Please try again later.'];
        }

        $oldMac = $client->mac_address;

        $bound = $this->mikrotikService->setHotspotUserAddress($client->username, $newMac);

        if ($oldMac && strtolower($oldMac) !== strtolower($newMac)) {
            $this->mikrotikService->removeHotspotHostByMac($oldMac);
            $this->mikrotikService->removeHotspotActiveByMac($oldMac);
            $this->mikrotikService->removeHotspotCookieByMac($oldMac);
        }

        $this->mikrotikService->kickUser($client->username);

        $this->mikrotikService->disconnect($router->ip_address);

        if ($bound === false) {
            return ['success' => false, 'message' => 'Failed to bind the new MAC address.'];
        }

        return ['success' => true, 'message' => 'MAC address updated successfully.'];
    }
}
