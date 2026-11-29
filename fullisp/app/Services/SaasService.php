<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\SaBalance;
use App\Models\SaInvoice;
use Illuminate\Support\Carbon;

class SaasService
{
    public function nextIspId(): int
    {
        $start = (int) config('saas.isp_id_start', 1087);
        $max = Admin::query()->withoutGlobalScopes()->max('isp_id');

        return $max ? max($start, $max + 1) : $start;
    }

    /**
     * The billing period that contains the given date, based on the admin's
     * billing start (approval) date.
     *
     * @return array{0: Carbon, 1: Carbon} [start, end]
     */
    public function periodFor(Admin $admin, ?Carbon $date = null): ?array
    {
        if (! $admin->billing_start_date) {
            return null;
        }

        $base = Carbon::parse($admin->billing_start_date)->startOfDay();
        $date = ($date ?: now())->startOfDay();

        if ($date->lt($base)) {
            return null;
        }

        $months = ($date->year - $base->year) * 12 + ($date->month - $base->month);
        if ($date->day < $base->day) {
            $months -= 1;
        }

        $start = $base->copy()->addMonthsNoOverflow($months);
        $end = $start->copy()->addMonthNoOverflow();

        return [$start, $end];
    }

    public function currentInvoice(Admin $admin): ?SaInvoice
    {
        $period = $this->periodFor($admin);

        if (! $period) {
            return null;
        }

        return $admin->saInvoices()
            ->whereDate('period_start', $period[0]->toDateString())
            ->first();
    }

    /**
     * Generate the invoice for the period that contains today, if missing.
     */
    public function ensureCurrentInvoice(Admin $admin): ?SaInvoice
    {
        $period = $this->periodFor($admin);

        if (! $period) {
            return null;
        }

        $existing = $this->currentInvoice($admin);

        if ($existing) {
            return $existing;
        }

        $invoiceNo = 'BIL-'.$admin->isp_id.'-'.$period[0]->format('Ym');

        // The invoice number uniquely identifies the (isp, billing month). If an
        // invoice already exists for it (e.g. period_start shifted after the
        // billing start date changed), reuse it instead of hitting the unique key.
        $existing = SaInvoice::where('invoice_no', $invoiceNo)->first();

        if ($existing) {
            return $existing;
        }

        return SaInvoice::create([
            'admin_id' => $admin->id,
            'invoice_no' => $invoiceNo,
            'period_start' => $period[0]->toDateString(),
            'period_end' => $period[1]->toDateString(),
            'amount' => $admin->monthly_fee ?: 0,
            'status' => 'pending',
        ]);
    }

    /**
     * Run billing for all approved admins: create current invoices and
     * auto-settle any invoice covered by the advance balance.
     */
    public function runBilling(): array
    {
        $created = 0;
        $settled = 0;

        $admins = Admin::query()
            ->withoutGlobalScopes()
            ->where('approved', true)
            ->whereNotNull('billing_start_date')
            ->get();

        foreach ($admins as $admin) {
            if (! $admin->status) {
                continue;
            }

            $invoice = $this->ensureCurrentInvoice($admin);

            if ($invoice && $invoice->wasRecentlyCreated) {
                $created++;
            }

            $settled += $this->autoSettle($admin);
        }

        return ['created' => $created, 'settled' => $settled];
    }

    /**
     * Settle pending invoices from the advance balance (oldest first).
     */
    public function autoSettle(Admin $admin): int
    {
        $settled = 0;

        $pending = $admin->saInvoices()
            ->where('status', 'pending')
            ->orderBy('period_start')
            ->get();

        foreach ($pending as $invoice) {
            $balance = (float) $admin->advance_balance;

            if ($balance < (float) $invoice->amount) {
                break;
            }

            $this->settleInvoice($invoice, 'balance', ['source' => 'advance_balance']);
            $settled++;
            $admin->refresh();
        }

        return $settled;
    }

    public function settleInvoice(SaInvoice $invoice, string $method, array $gatewayResponse = []): void
    {
        $admin = $invoice->admin;

        if (! $admin) {
            return;
        }

        $balanceAfter = (float) $admin->advance_balance - (float) $invoice->amount;

        $admin->update(['advance_balance' => $balanceAfter]);

        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
            'method' => $method,
            'gateway_response' => $gatewayResponse,
        ]);

        SaBalance::create([
            'admin_id' => $admin->id,
            'type' => 'debit',
            'amount' => $invoice->amount,
            'balance_after' => $balanceAfter,
            'reference' => $invoice->invoice_no,
            'method' => $method,
            'status' => 'completed',
            'gateway_response' => $gatewayResponse,
            'notes' => 'Invoice settled: '.$invoice->invoice_no,
        ]);
    }

    public function creditBalance(Admin $admin, float $amount, string $reference, ?string $method = null, array $gatewayResponse = [], string $status = 'completed'): void
    {
        $balanceAfter = (float) $admin->advance_balance + $amount;

        $admin->update(['advance_balance' => $balanceAfter]);

        SaBalance::create([
            'admin_id' => $admin->id,
            'type' => 'credit',
            'amount' => $amount,
            'balance_after' => $balanceAfter,
            'reference' => $reference,
            'method' => $method,
            'status' => $status,
            'gateway_response' => $gatewayResponse,
            'notes' => 'Advance recharge',
        ]);

        $this->autoSettle($admin);
    }

    public function billingState(Admin $admin): array
    {
        $invoice = $this->currentInvoice($admin);

        if (! $invoice || ! $admin->billing_start_date) {
            return [
                'configured' => false,
                'locked' => false,
                'notice' => false,
                'invoice' => null,
                'days_to_expiry' => null,
            ];
        }

        $today = Carbon::today();
        $daysToExpiry = (int) $today->diffInDays(Carbon::parse($invoice->period_end), false);
        $isPaid = $invoice->status === 'paid';

        $locked = ! $isPaid && $daysToExpiry < 0;
        $notice = ! $isPaid && ! $locked && $daysToExpiry <= (int) config('saas.notice_before_days', 7);

        return [
            'configured' => true,
            'locked' => $locked,
            'notice' => $notice,
            'invoice' => $invoice,
            'days_to_expiry' => $daysToExpiry,
            'next_period_end' => $invoice->period_end,
        ];
    }

    public function extendInvoice(SaInvoice $invoice, int $days, ?string $note = null): void
    {
        $invoice->update([
            'period_end' => $invoice->period_end->copy()->addDays($days),
            'notes' => trim($note ?: ($invoice->notes ?: '').' Extended by '.$days.' day(s)'),
        ]);
    }
}
