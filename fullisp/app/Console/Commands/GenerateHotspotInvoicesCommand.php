<?php

namespace App\Console\Commands;

use App\Services\HotspotBillingService;
use Illuminate\Console\Command;

class GenerateHotspotInvoicesCommand extends Command
{
    protected $signature = 'billing:hotspot-invoices
        {--admin= : Only process this admin id}';

    protected $description = 'Generate monthly hotspot invoices for Fix (recurring) clients';

    public function handle(): int
    {
        $adminId = $this->option('admin') ? (int) $this->option('admin') : null;
        $service = new HotspotBillingService(app(\App\Services\SmsService::class), $adminId);

        $report = $service->generateDueInvoices();

        $this->components->twoColumnDetail('Draft invoices created', (string) $report['created']);
        $this->components->twoColumnDetail('Drafts issued (unpaid)', (string) $report['issued']);

        return self::SUCCESS;
    }
}
