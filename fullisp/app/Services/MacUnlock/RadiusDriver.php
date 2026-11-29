<?php

namespace App\Services\MacUnlock;

use App\Models\Client;
use App\Models\RadiusUser;

class RadiusDriver implements MacBindDriver
{
    public function mode(): string
    {
        return 'radius';
    }

    public function unbindAndBind(Client $client, string $newMac): array
    {
        RadiusUser::updateOrCreate(
            ['client_id' => $client->id],
            ['username' => $client->username, 'mac_address' => $newMac]
        );

        return ['success' => true, 'message' => 'MAC address updated in the RADIUS user store.'];
    }
}
