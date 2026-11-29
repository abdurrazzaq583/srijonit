<?php

namespace App\Console\Commands;

use App\Services\HotspotBillingService;
use App\Services\SmsService;
use Illuminate\Console\Command;

class SendHotspotInvoiceRemindersCommand extends Command
{
    protected $signature = 'billing:hotspot-reminders
        {--admin= : Only process this admin id}';

    protected $description = 'SMS-remind Fix clients whose hotspot invoice is due in 3 days';

    public function handle(SmsService $sms): int
    {
        $adminId = $this->option('admin') ? (int) $this->option('admin') : null;
        $service = new HotspotBillingService($sms, $adminId);

        $sent = $service->sendDueReminders();

        if (! $sms->configured()) {
            $this->components->warn('SMS provider not configured - reminders were logged (demo mode).');
        }

        $this->components->twoColumnDetail('Reminders sent', (string) $sent);

        return self::SUCCESS;
    }
}
