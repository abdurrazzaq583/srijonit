<?php

namespace App\Services\MacUnlock;

use App\Models\Client;

interface MacBindDriver
{
    public function mode(): string;

    /**
     * @return array{success: bool, message: string}
     */
    public function unbindAndBind(Client $client, string $newMac): array;
}
