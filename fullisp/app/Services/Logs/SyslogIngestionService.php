<?php

namespace App\Services\Logs;

use App\Services\BtrcLogStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns raw syslog datagrams from a MikroTik into:
 *   - the existing BTRC activity/session mirror (BtrcLogStorage)
 *   - normalised NAT rows in ClickHouse (or MySQL fallback)
 *
 * NAT rows are buffered and flushed in batches: a busy CGNAT router can emit
 * hundreds of packets per second and one INSERT per packet is not viable.
 */
class SyslogIngestionService
{
    /** @var array<int, array<string, mixed>> */
    private array $buffer = [];

    private ?string $bufferStartedAt = null;

    private int $batchSize;

    private int $flushSeconds;

    public function __construct(
        private readonly BtrcLogStorage $btrc,
        private readonly NatLogParser $parser,
        private readonly LogStorageService $storage,
    ) {
        $this->batchSize = max(1, (int) config('monitoring.syslog.batch_size', 200));
        $this->flushSeconds = max(1, (int) config('monitoring.syslog.flush_seconds', 2));
    }

    /**
     * @return array{event_type:string, nat:bool, router:?int, stored:int, driver:string}
     */
    public function ingest(string $raw, string $routerIp, ?string $receivedAt = null): array
    {
        $message = $this->clean($raw);

        if ($message === '') {
            return ['event_type' => 'ignored', 'nat' => false, 'router' => null, 'stored' => 0, 'driver' => $this->storage->driver()];
        }

        $router = DB::table('routers')->where('ip_address', $routerIp)->first();

        if (! $router) {
            // Unknown sender: keep the raw line in the general log so the
            // operator can see misconfigured devices, but never trust it for
            // customer attribution.
            $this->storeUnknown($routerIp, $message, $receivedAt);

            return ['event_type' => 'unknown-router', 'nat' => false, 'router' => null, 'stored' => 0, 'driver' => $this->storage->driver()];
        }

        $parsed = $this->btrc->storeSyslog($router, $routerIp, $message, $receivedAt);

        $nat = $this->parser->parse($message, (int) $router->admin_id, (int) $router->id);

        if ($nat) {
            $this->buffer[] = $nat;

            if ($this->bufferStartedAt === null) {
                $this->bufferStartedAt = microtime(true);
            }

            $stored = count($this->buffer) >= $this->batchSize ? $this->flush() : 0;

            return [
                'event_type' => $nat['event_type'] ?? 'nat',
                'nat' => true,
                'router' => (int) $router->id,
                'stored' => $stored,
                'driver' => $this->storage->driver(),
            ];
        }

        return [
            'event_type' => (string) ($parsed['event_type'] ?? 'raw'),
            'nat' => false,
            'router' => (int) $router->id,
            'stored' => 0,
            'driver' => $this->storage->driver(),
        ];
    }

    /**
     * Flush buffered NAT rows when the batch is full or the age threshold is
     * passed. Call this on every listener tick.
     */
    public function maybeFlush(): int
    {
        if ($this->buffer === []) {
            return 0;
        }

        $age = $this->bufferStartedAt === null ? $this->flushSeconds : microtime(true) - $this->bufferStartedAt;

        if (count($this->buffer) >= $this->batchSize || $age >= $this->flushSeconds) {
            return $this->flush();
        }

        return 0;
    }

    /**
     * Write everything currently buffered.
     */
    public function flush(): int
    {
        if ($this->buffer === []) {
            return 0;
        }

        $rows = $this->buffer;
        $this->buffer = [];
        $this->bufferStartedAt = null;

        try {
            $result = $this->storage->storeNatBatch($rows);

            return (int) $result['stored'];
        } catch (\Throwable $e) {
            Log::error('NAT log batch write failed: '.$e->getMessage(), ['rows' => count($rows)]);

            return 0;
        }
    }

    public function bufferCount(): int
    {
        return count($this->buffer);
    }

    /**
     * Strip the RFC3164 PRI / timestamp / hostname prefix RouterOS adds.
     */
    private function clean(string $raw): string
    {
        $message = trim($raw);

        // <134>1 2026-11-03T... or <134>Nov  3 12:00:00 host
        $message = preg_replace('/^<\d{1,3}>/', '', $message) ?? $message;

        if (preg_match('/^[A-Z][a-z]{2}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}\s+\S+\s+(.*)$/s', $message, $m)) {
            $message = $m[1];
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}T\S+\s+\S+\s+(.*)$/s', $message, $m)) {
            $message = $m[1];
        }

        return trim($message);
    }

    private function storeUnknown(string $routerIp, string $message, ?string $receivedAt): void
    {
        try {
            $this->btrc->ensureSchema();

            DB::table('logs')->insert([
                'admin_id' => null,
                'router_ip' => $routerIp,
                'message' => mb_substr($message, 0, 8000),
                'severity' => 'warning',
                'created_at' => $receivedAt ?: now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not store unknown-router syslog: '.$e->getMessage());
        }
    }
}
