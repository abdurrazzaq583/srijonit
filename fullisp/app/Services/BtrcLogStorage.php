<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BtrcLogStorage
{
    private bool $schemaReady = false;

    public function __construct(private readonly BtrcLogParser $parser) {}

    public function ensureSchema(): void
    {
        if ($this->schemaReady) {
            return;
        }

        if (! Schema::hasTable('logs')) {
            Schema::create('logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('router_ip', 45)->nullable();
                $table->string('severity', 50)->nullable();
                $table->text('message');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('btrc_activity_logs')) {
            Schema::create('btrc_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id');
                $table->unsignedBigInteger('router_id')->nullable();
                $table->string('router_name')->nullable();
                $table->string('router_ip', 45)->nullable();
                $table->string('subscriber_username', 100)->nullable();
                $table->string('subscriber_ip', 45)->nullable();
                $table->string('subscriber_mac', 32)->nullable();
                $table->string('event_type', 50);
                $table->string('protocol', 20)->nullable();
                $table->string('source_ip', 45)->nullable();
                $table->unsignedInteger('source_port')->nullable();
                $table->string('destination_ip', 45)->nullable();
                $table->unsignedInteger('destination_port')->nullable();
                $table->string('domain', 255)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('status', 50)->nullable();
                $table->text('raw_message')->nullable();
                $table->timestamp('logged_at')->useCurrent();

                $table->index(['admin_id', 'logged_at']);
                $table->index(['subscriber_username', 'logged_at']);
                $table->index(['subscriber_ip', 'logged_at']);
                $table->index(['domain', 'logged_at']);
                $table->index(['destination_ip', 'logged_at']);
            });
        }

        $this->ensureBtrcColumn('user_type', fn (Blueprint $table) => $table->string('user_type', 30)->nullable());
        $this->ensureBtrcColumn('customer_name', fn (Blueprint $table) => $table->string('customer_name')->nullable());
        $this->ensureBtrcColumn('customer_id', fn (Blueprint $table) => $table->string('customer_id', 100)->nullable());
        $this->ensureBtrcColumn('mobile_no', fn (Blueprint $table) => $table->string('mobile_no', 30)->nullable());
        $this->ensureBtrcColumn('session_id', fn (Blueprint $table) => $table->string('session_id', 100)->nullable());
        $this->ensureBtrcColumn('zone_name', fn (Blueprint $table) => $table->string('zone_name')->nullable());
        $this->ensureBtrcColumn('public_nat_ip', fn (Blueprint $table) => $table->string('public_nat_ip', 45)->nullable());
        $this->ensureBtrcColumn('public_nat_port', fn (Blueprint $table) => $table->unsignedInteger('public_nat_port')->nullable());

        if (! Schema::hasTable('isp_connection_logs')) {
            Schema::create('isp_connection_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id');
                $table->unsignedBigInteger('router_id');
                $table->string('username', 100)->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('mac', 20)->nullable();
                $table->string('event_type', 50)->nullable();
                $table->string('status', 20)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['username', 'ip', 'created_at'], 'btrc_search_idx');
                $table->index(['router_id', 'created_at']);
                $table->index(['admin_id', 'created_at']);
            });
        }

        $this->schemaReady = true;
    }

    public function storeSyslog(object $router, string $routerIp, string $message, ?string $receivedAt = null): array
    {
        $this->ensureSchema();

        $loggedAt = $receivedAt ?: now()->toDateTimeString();
        $message = trim($message);

        if ($this->isApiPollNoise($message)) {
            return [
                'event_type' => 'ignored',
                'raw_message' => $message,
            ];
        }

        $parsed = $this->parser->parse($message);
        $parsed = $this->enrichSubscriber($router, $parsed);

        DB::table('logs')->insert([
            'admin_id' => $router->admin_id ?? auth('admin')->id(),
            'router_ip' => $routerIp,
            'message' => $message,
            'severity' => $this->detectSeverity($message),
            'created_at' => $loggedAt,
        ]);

        DB::table('btrc_activity_logs')->insert(array_merge([
            'admin_id' => $router->admin_id ?? auth('admin')->id(),
            'router_id' => $router->id,
            'router_name' => $router->name,
            'router_ip' => $routerIp,
            'logged_at' => $loggedAt,
        ], $this->allowedBtrcFields($parsed)));

        $this->storeSessionMirror($router, $parsed, $loggedAt);

        return $parsed;
    }

    private function enrichSubscriber(object $router, array $parsed): array
    {
        $subscriberIp = $parsed['subscriber_ip'] ?? $parsed['source_ip'] ?? null;

        if (! $subscriberIp || ! empty($parsed['subscriber_username'])) {
            return $parsed;
        }

        $session = DB::table('btrc_activity_logs')
            ->where('admin_id', $router->admin_id ?? auth('admin')->id())
            ->where('router_id', $router->id)
            ->where('subscriber_ip', $subscriberIp)
            ->whereNotNull('subscriber_username')
            ->orderByDesc('logged_at')
            ->first();

        if ($session) {
            $parsed['subscriber_username'] = $session->subscriber_username;
            $parsed['subscriber_mac'] = $parsed['subscriber_mac'] ?? $session->subscriber_mac;

            return $parsed;
        }

        $user = DB::table('pppoe_users')
            ->where('admin_id', $router->admin_id ?? auth('admin')->id())
            ->where('router_id', $router->id)
            ->where('remote_address', $subscriberIp)
            ->first();

        if ($user) {
            $parsed['subscriber_username'] = $user->username;
            $parsed['subscriber_mac'] = $parsed['subscriber_mac'] ?? $user->caller_id;
        }

        return $parsed;
    }

    private function isApiPollNoise(string $message): bool
    {
        $lower = strtolower($message);

        return str_contains($lower, 'system,info,account')
            && str_contains($lower, ' via api')
            && (
                str_contains($lower, 'logged in from')
                || str_contains($lower, 'logged out from')
            );
    }

    private function storeSessionMirror(object $router, array $parsed, string $loggedAt): void
    {
        if (! in_array($parsed['event_type'] ?? '', ['session', 'pppoe-up', 'pppoe-down'], true)) {
            return;
        }

        DB::table('isp_connection_logs')->insert([
            'admin_id' => $router->admin_id ?? auth('admin')->id(),
            'router_id' => $router->id,
            'username' => $parsed['subscriber_username'] ?? null,
            'ip' => $parsed['subscriber_ip'] ?? null,
            'mac' => $parsed['subscriber_mac'] ?? null,
            'event_type' => $parsed['event_type'] ?? 'session',
            'status' => $parsed['status'] ?? null,
            'created_at' => $loggedAt,
        ]);
    }

    private function ensureBtrcColumn(string $column, callable $definition): void
    {
        if (Schema::hasColumn('btrc_activity_logs', $column)) {
            return;
        }

        Schema::table('btrc_activity_logs', function (Blueprint $table) use ($definition) {
            $definition($table);
        });
    }

    private function allowedBtrcFields(array $parsed): array
    {
        $fields = [
            'subscriber_username',
            'subscriber_ip',
            'subscriber_mac',
            'user_type',
            'customer_name',
            'customer_id',
            'mobile_no',
            'session_id',
            'zone_name',
            'event_type',
            'protocol',
            'source_ip',
            'source_port',
            'public_nat_ip',
            'public_nat_port',
            'destination_ip',
            'destination_port',
            'domain',
            'url',
            'status',
            'raw_message',
        ];

        return array_intersect_key($parsed, array_flip($fields)) + [
            'event_type' => 'raw',
            'raw_message' => $parsed['raw_message'] ?? null,
        ];
    }

    private function detectSeverity(string $message): string
    {
        $message = strtolower($message);

        return match (true) {
            str_contains($message, 'error') || str_contains($message, 'failed') => 'error',
            str_contains($message, 'warning') || str_contains($message, 'warn') => 'warning',
            default => 'info',
        };
    }
}
