<?php

namespace App\Jobs;

use App\Services\BtrcLogStorage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessMikrotikEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private array $data,
        private int $routerId,
        private int $userId,
    ) {}

    public function handle(BtrcLogStorage $storage): void
    {
        $storage->ensureSchema();

        DB::table('isp_connection_logs')->insert([
            'user_id' => $this->userId,
            'router_id' => $this->routerId,
            'username' => $this->data['username'] ?? null,
            'ip' => $this->data['ip'] ?? null,
            'mac' => $this->data['mac'] ?? null,
            'event_type' => $this->data['event'] ?? null,
            'status' => $this->data['status'] ?? 'unknown',
            'created_at' => now(),
        ]);

        $router = DB::table('routers')->where('id', $this->routerId)->first();

        DB::table('btrc_activity_logs')->insert([
            'user_id' => $this->userId,
            'router_id' => $this->routerId,
            'router_name' => $router?->name,
            'router_ip' => $router?->ip_address,
            'subscriber_username' => $this->data['username'] ?? null,
            'subscriber_ip' => $this->data['ip'] ?? null,
            'subscriber_mac' => $this->data['mac'] ?? null,
            'event_type' => $this->data['event'] ?? 'session',
            'status' => $this->data['status'] ?? 'unknown',
            'raw_message' => json_encode($this->data, JSON_UNESCAPED_SLASHES),
            'logged_at' => now(),
        ]);
    }
}
