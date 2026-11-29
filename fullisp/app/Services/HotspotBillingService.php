<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-invoicing + reminders for hotspot "Fix" (recurring monthly) clients.
 *
 * Cycle model: a Fix client's current term ends at `clients.expire_at`. The
 * invoice for the NEXT term opens 3 days before that date (status "draft"),
 * then becomes "unpaid" on the expiry date itself. Paying the invoice (via the
 * recharge/payment flows) marks it paid and moves `expire_at` forward one month.
 */
class HotspotBillingService
{
    /** How many days before expiry the pre-bill (draft) is generated. */
    public const PREBILL_DAYS = 3;

    /** How many days before expiry the SMS reminder is sent. */
    public const REMINDER_DAYS = 3;

    public function __construct(private SmsService $sms, private ?int $adminId = null)
    {
    }

    /**
     * Fix clients = manually added (registered_by=admin) holding a recurring
     * package, with a known expiry to bill against.
     */
    public function recurringClients()
    {
        return Client::query()
            ->with(['package', 'sellingPackage.basePackage', 'admin'])
            ->where('registered_by', 'admin')
            ->whereNotNull('expire_at')
            ->whereIn('status', ['active', 'expired'])
            ->when($this->adminId, fn ($q) => $q->where('admin_id', $this->adminId))
            ->get()
            ->filter(fn (Client $c) => $this->isRecurring($c));
    }

    public function isRecurring(Client $client): bool
    {
        return (bool) ($client->package?->isRecurring() || $client->sellingPackage?->isRecurring());
    }

    public function priceFor(Client $client): float
    {
        return (float) ($client->sellingPackage?->price ?? $client->package?->price ?? 0);
    }

    /**
     * Create the draft pre-bill (3 days before expiry) and promote drafts to
     * "unpaid" once the expiry date is reached.
     *
     * @return array{created:int,issued:int}
     */
    public function generateDueInvoices(): array
    {
        $created = 0;
        $issued = 0;
        $now = now();
        $window = $now->copy()->addDays(self::PREBILL_DAYS);

        foreach ($this->recurringClients() as $client) {
            $expiry = $client->expire_at;

            // Only start pre-billing inside the window; skip far-future terms.
            if ($expiry->greaterThan($window)) {
                continue;
            }

            $periodStart = $expiry->copy()->startOfDay();
            $periodEnd = $expiry->copy()->addMonthNoOverflow()->startOfDay();

            $invoice = ClientInvoice::withoutGlobalScope('admin')
                ->where('client_id', $client->id)
                ->whereDate('period_start', $periodStart)
                ->first();

            if (! $invoice) {
                ClientInvoice::withoutGlobalScope('admin')->create([
                    'admin_id' => $client->admin_id,
                    'client_id' => $client->id,
                    'package_id' => $client->package_id,
                    'selling_package_id' => $client->selling_package_id,
                    'router_id' => $client->router_id,
                    'invoice_no' => ClientInvoice::nextInvoiceNo($client->id, $periodStart),
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'due_date' => $periodStart,
                    'amount' => $this->priceFor($client),
                    'status' => $now->greaterThanOrEqualTo($expiry)
                        ? ClientInvoice::STATUS_UNPAID
                        : ClientInvoice::STATUS_DRAFT,
                    'generated_at' => $now,
                ]);
                $created++;

                continue;
            }

            if ($invoice->status === ClientInvoice::STATUS_DRAFT && $now->greaterThanOrEqualTo($expiry)) {
                $invoice->update(['status' => ClientInvoice::STATUS_UNPAID]);
                $issued++;
            }
        }

        return ['created' => $created, 'issued' => $issued];
    }

    /**
     * SMS the reminder 3 days before expiry for open (draft/unpaid) invoices.
     * Each invoice is reminded at most once.
     */
    public function sendDueReminders(): int
    {
        $sent = 0;
        $now = now();
        $window = $now->copy()->addDays(self::REMINDER_DAYS);

        $invoices = ClientInvoice::withoutGlobalScope('admin')
            ->with('client')
            ->open()
            ->where('reminders_sent', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $now->toDateString())
            ->whereDate('due_date', '<=', $window->toDateString())
            ->when($this->adminId, fn ($q) => $q->where('admin_id', $this->adminId))
            ->get();

        foreach ($invoices as $invoice) {
            $client = $invoice->client;

            if (! $client || blank($client->phone)) {
                continue;
            }

            $this->sms->send($client->phone, $this->reminderMessage($client, $invoice));

            $invoice->update([
                'reminders_sent' => $invoice->reminders_sent + 1,
                'last_reminder_at' => $now,
            ]);

            $sent++;
        }

        return $sent;
    }

    public function reminderMessage(Client $client, ClientInvoice $invoice): string
    {
        $brand = Setting::get('site_name') ?: config('app.name', 'WiFi');
        $name = $client->full_name ?: $client->username;
        $due = $invoice->due_date?->format('d-m-Y') ?? '';

        return trim(sprintf(
            '%s: প্রিয় %s, আপনার ইন্টারনেট প্যাকেজ %s তারিখে শেষ হবে। অনুগ্রহ করে %s টাকা বিল পরিশোধ করুন। ধন্যবাদ।',
            $brand,
            $name,
            $due,
            number_format((float) $invoice->amount, 0),
        ));
    }

    /**
     * Apply a payment to a client's open invoices (oldest first). Called from
     * the recharge / gateway payment flows once money has been received.
     */
    public function markPaidForClient(Client $client, float $amount, array $meta = []): void
    {
        if ($amount <= 0) {
            return;
        }

        DB::transaction(function () use ($client, $amount, $meta) {
            $invoices = ClientInvoice::withoutGlobalScope('admin')
                ->where('client_id', $client->id)
                ->open()
                ->orderBy('due_date')
                ->orderBy('id')
                ->get();

            $remaining = $amount;

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $due = $invoice->dueAmount();
                $applied = min($remaining, $due);
                $remaining -= $applied;

                $paid = (float) $invoice->paid_amount + $applied;
                $isSettled = $paid + 0.001 >= (float) $invoice->amount;

                $invoice->update([
                    'paid_amount' => $paid,
                    'status' => $isSettled ? ClientInvoice::STATUS_PAID : ClientInvoice::STATUS_UNPAID,
                    'paid_at' => $isSettled ? now() : $invoice->paid_at,
                    'note' => trim(($invoice->note ?: '').' '.($meta['note'] ?? 'Payment received')),
                ]);
            }
        });
    }
}
