<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\AiIntelligenceService;
use App\Services\PppoeService;
use Illuminate\Console\Command;

class AiGuardCommand extends Command
{
    protected $signature = 'ai:guard
        {--sync-only : Only sync PPPoE sessions and reprovision missing secrets, skip alerts}';

    protected $description = 'Run the AI intelligence pass for PPPoE: sync, watchdog, anomalies, churn and router health';

    public function handle(AiIntelligenceService $ai, PppoeService $pppoeService): int
    {
        if (! $this->option('sync-only') && ! Setting::get('ai_enabled', '1')) {
            $this->warn('AI intelligence is disabled (ai_enabled=0). Nothing to do.');

            return self::SUCCESS;
        }

        $this->info('[1/2] Reprovisioning missing PPPoE secrets (auto-reconnect)...');
        $watchdog = $pppoeService->watchdog();
        $this->info('    Reprovisioned: '.($watchdog['reprovisioned'] ?? 0));

        if ($this->option('sync-only')) {
            $this->info('[2/2] Syncing PPPoE active sessions (sync-only)...');
            $pppoeService->syncActive();

            return self::SUCCESS;
        }

        $this->info('[2/2] Running AI pass (sync, anomalies, churn, health)...');
        $result = $ai->run();

        $this->info('    Routers synced: '.count($result['networks_synced']));
        $this->info('    Anomaly alerts: '.count($result['anomalies']));
        $this->info('    Churn alerts: '.count($result['churn_alerts']));
        $this->info('    Health alerts: '.count($result['health_alerts']));

        return self::SUCCESS;
    }
}
