<?php

namespace App\Services;

use App\Models\PppoeInvoice;
use App\Models\PppoeInvoicePayment;
use App\Models\PppoeUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Port of the Pop.html invoice engine (generateDynamicAutomatedInvoices,
 * recalcClientState, executeInvoiceRechargeTx, getExpireDate).
 */
class PppoeBillingService
{
    private const MAX_SCHEDULE = 48;

    /**
     * Rebuild the invoice schedule for a client up to the current month.
     * Existing invoices are kept; only amount/expire/tag are corrected.
     *
     * @return int number of invoices that were newly created
     */
    public function generateFor(PppoeUser $user): int
    {
        $this->syncAccount($user);

        if (! $user->activation_date || (float) $user->monthly_bill <= 0) {
            return 0;
        }

        $schedule = $this->buildSchedule($user);
        $created = 0;

        foreach ($schedule as $row) {
            $invoice = PppoeInvoice::firstOrCreate(
                [
                    'pppoe_user_id' => $user->id,
                    'year' => $row['year'],
                    'month' => $row['month'],
                ],
                [
                    'admin_id' => $user->admin_id,
                    'router_id' => $user->router_id,
                    'amount' => $row['amount'],
                    'expire_date' => $row['expire_date'],
                    'billing_date' => Carbon::today()->toDateString(),
                    'cycle_tag' => $row['cycle_tag'],
                    'invoice_no' => sprintf('INV-%d-%04d%02d', $user->id, $row['year'], $row['month']),
                    'status' => PppoeInvoice::STATUS_UNPAID,
                ]
            );

            if ($invoice->wasRecentlyCreated) {
                $created++;

                continue;
            }

            $dirty = [];
            if ((float) $invoice->amount !== (float) $row['amount']) {
                $dirty['amount'] = $row['amount'];
            }
            if ($invoice->expire_date?->toDateString() !== $row['expire_date']) {
                $dirty['expire_date'] = $row['expire_date'];
            }
            if ($invoice->cycle_tag !== $row['cycle_tag']) {
                $dirty['cycle_tag'] = $row['cycle_tag'];
            }

            if ($dirty !== []) {
                $invoice->fill($dirty);
                $invoice->status = $this->statusFor($invoice->amount, $invoice->paid_amount);
                $invoice->save();
            }
        }

        return $created;
    }

    /**
     * @return int number of clients that received new invoices
     */
    public function generateForAdmin(int $adminId): int
    {
        $touched = 0;

        PppoeUser::where('admin_id', $adminId)
            ->whereNotNull('activation_date')
            ->chunkById(200, function ($users) use (&$touched) {
                foreach ($users as $user) {
                    if ($this->generateFor($user) > 0) {
                        $touched++;
                    }
                }
            });

        return $touched;
    }

    /**
     * Due / block / payment status derived from the invoice list.
     *
     * @return array{totalDue: float, isBlocked: bool, status: string, paymentStatus: string, nextExpireDate: ?string}
     */
    public function recalc(PppoeUser $user): array
    {
        $invoices = $user->relationLoaded('invoices') ? $user->invoices : $user->invoices()->get();

        $totalDue = round($invoices->sum(fn ($invoice) => (float) $invoice->amount - (float) $invoice->paid_amount), 2);
        $totalDue = max(0, $totalDue);

        $today = Carbon::today()->toDateString();
        $isBlocked = $invoices->contains(
            fn ($invoice) => $invoice->status !== PppoeInvoice::STATUS_PAID
                && $invoice->expire_date !== null
                && $invoice->expire_date->toDateString() < $today
        );

        if ($totalDue <= 0) {
            $paymentStatus = 'PAID';
        } elseif ($invoices->contains('status', PppoeInvoice::STATUS_PARTIAL)) {
            $paymentStatus = 'PARTIAL';
        } else {
            $paymentStatus = 'UNPAID';
        }

        $nextExpireDate = $invoices->last()?->expire_date?->toDateString();

        return [
            'totalDue' => $totalDue,
            'isBlocked' => $isBlocked,
            'status' => $isBlocked ? 'EXPIRED / BLOCKED' : 'ACTIVE',
            'paymentStatus' => $paymentStatus,
            'nextExpireDate' => $nextExpireDate,
        ];
    }

    /**
     * Apply a full or partial payment to a single invoice.
     */
    public function pay(PppoeInvoice $invoice, float $amount, array $meta = []): bool
    {
        $amount = round($amount, 2);

        if ($amount <= 0 || $amount > $invoice->due + 0.009) {
            return false;
        }

        return (bool) DB::transaction(function () use ($invoice, $amount, $meta) {
            $locked = PppoeInvoice::whereKey($invoice->id)->lockForUpdate()->first();
            if (! $locked || $amount > $locked->due + 0.009) {
                return false;
            }

            $paid = round((float) $locked->paid_amount + $amount, 2);
            $due = round((float) $locked->amount - $paid, 2);

            $locked->paid_amount = $paid;
            $locked->status = $this->statusFor($locked->amount, $paid);
            $locked->save();

            $payment = PppoeInvoicePayment::create([
                'admin_id' => $locked->admin_id,
                'pppoe_invoice_id' => $locked->id,
                'pppoe_user_id' => $locked->pppoe_user_id,
                'amount' => $amount,
                'running_paid' => $paid,
                'running_due' => max(0, $due),
                'paid_at' => $meta['paid_at'] ?? Carbon::now(),
                'method' => $meta['method'] ?? 'cash',
                'note' => $meta['note'] ?? null,
                'processed_by' => $meta['processed_by'] ?? null,
            ]);

            if ($mirrored = $this->mirrorPayment($payment)) {
                $payment->billing_payment_id = $mirrored;
                $payment->save();
            }

            return true;
        });
    }

    /**
     * Full payment history for a client, newest first.
     */
    public function history(PppoeUser $user)
    {
        return PppoeInvoicePayment::with('invoice')
            ->where('pppoe_user_id', $user->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Cancel a payment and roll the invoice back to its previous state.
     */
    public function voidPayment(PppoeInvoicePayment $payment): bool
    {
        return (bool) DB::transaction(function () use ($payment) {
            $invoice = PppoeInvoice::whereKey($payment->pppoe_invoice_id)->lockForUpdate()->first();
            if (! $invoice) {
                return false;
            }

            $invoice->paid_amount = max(0, round((float) $invoice->paid_amount - (float) $payment->amount, 2));
            $invoice->status = $this->statusFor($invoice->amount, $invoice->paid_amount);
            $invoice->save();

            $this->unmirrorPayment($payment);
            $payment->delete();

            return true;
        });
    }

    /**
     * Drop the legacy billing row set that mirrors a client, used on delete.
     */
    public function deleteAccount(PppoeUser $user): void
    {
        if (! Schema::hasTable('billing_accounts')) {
            return;
        }

        $accountIds = DB::table('billing_accounts')
            ->where('admin_id', $user->admin_id)
            ->where('pppoe_user_id', $user->id)
            ->pluck('id');

        if ($accountIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('billing_payments')) {
            DB::table('billing_payments')->whereIn('billing_account_id', $accountIds)->delete();
        }

        DB::table('billing_accounts')->whereIn('id', $accountIds)->delete();
    }

    /**
     * The PPPoE dashboard, reports and category screens all read the legacy
     * billing_accounts / billing_payments tables, so keep them in step with
     * the invoice ledger instead of leaving them empty.
     */
    private function syncAccount(PppoeUser $user): void
    {
        if (! $user->activation_date || ! Schema::hasTable('billing_accounts')) {
            return;
        }

        $values = [
            'branch_id' => $user->router?->branch_id,
            'router_id' => $user->router_id,
            'customer_type' => 'pppoe',
            'customer_name' => $user->client_name ?: $user->username,
            'username' => $user->username,
            'monthly_fee' => (float) $user->monthly_bill,
            'connection_fee' => 0,
            'status' => $user->is_disabled ? 'inactive' : 'active',
            'is_free' => (float) $user->monthly_bill <= 0,
            'billing_started_at' => $user->activation_date->toDateString(),
        ];

        $existing = DB::table('billing_accounts')
            ->where('admin_id', $user->admin_id)
            ->where('pppoe_user_id', $user->id)
            ->value('id');

        if ($existing) {
            DB::table('billing_accounts')->where('id', $existing)
                ->update($values + ['updated_at' => now()]);

            return;
        }

        DB::table('billing_accounts')->insert($values + [
            'admin_id' => $user->admin_id,
            'pppoe_user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function mirrorPayment(PppoeInvoicePayment $payment): ?int
    {
        if (! Schema::hasTable('billing_payments')) {
            return null;
        }

        $account = DB::table('billing_accounts')
            ->where('admin_id', $payment->admin_id)
            ->where('pppoe_user_id', $payment->pppoe_user_id)
            ->first(['id', 'branch_id']);

        if (! $account) {
            return null;
        }

        return DB::table('billing_payments')->insertGetId([
            'admin_id' => $payment->admin_id,
            'branch_id' => $account->branch_id,
            'billing_account_id' => $account->id,
            'amount' => $payment->amount,
            'payment_type' => 'monthly',
            'note' => $payment->note,
            'paid_at' => $payment->paid_at,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function unmirrorPayment(PppoeInvoicePayment $payment): void
    {
        if ($payment->billing_payment_id && Schema::hasTable('billing_payments')) {
            DB::table('billing_payments')->where('id', $payment->billing_payment_id)->delete();
        }
    }

    private function statusFor($amount, $paidAmount): string
    {
        if ((float) $paidAmount <= 0) {
            return PppoeInvoice::STATUS_UNPAID;
        }

        return (float) $paidAmount + 0.009 >= (float) $amount
            ? PppoeInvoice::STATUS_PAID
            : PppoeInvoice::STATUS_PARTIAL;
    }

    /**
     * @return array<int, array{year: int, month: int, amount: float, expire_date: string, cycle_tag: string}>
     */
    private function buildSchedule(PppoeUser $user): array
    {
        $activation = $user->activation_date->copy()->startOfDay();
        $monthlyBill = (float) $user->monthly_bill;
        $today = Carbon::today();
        $horizon = Carbon::create($today->year, $today->month, 1);
        $rows = [];

        if ($user->billing_type === 'fulled') {
            // Rule 2 - full monthly same-day (anniversary) cycle.
            $cursor = Carbon::create($activation->year, $activation->month, 1);

            for ($i = 0; $i <= self::MAX_SCHEDULE; $i++) {
                $rows[] = [
                    'year' => $cursor->year,
                    'month' => $cursor->month,
                    'amount' => round($monthlyBill, 2),
                    'expire_date' => $this->anniversaryExpireDate($activation, $cursor->year, $cursor->month),
                    'cycle_tag' => 'Anniversary Cycle',
                ];

                if ($cursor->gte($horizon)) {
                    break;
                }

                $cursor->addMonthsNoOverflow(1);
            }

            return $rows;
        }

        // Rule 1 - pro-rata first partial month, then standard fixed months.
        $cursor = $activation->copy();
        $first = true;

        while (Carbon::create($cursor->year, $cursor->month, 1)->lte($horizon)) {
            $year = $cursor->year;
            $month = $cursor->month;
            $day = $cursor->day;
            $lastDay = $cursor->daysInMonth;

            if ($first && $day > 1) {
                $remainingDays = $lastDay - $day + 1;
                $amount = round(($monthlyBill / $lastDay) * $remainingDays, 2);
                $cycleTag = 'Pro-rata: '.$remainingDays.' Days';
            } else {
                $amount = round($monthlyBill, 2);
                $cycleTag = 'Standard Fixed Month';
            }

            $rows[] = [
                'year' => $year,
                'month' => $month,
                'amount' => $amount,
                'expire_date' => Carbon::create($year, $month, $lastDay)->toDateString(),
                'cycle_tag' => $cycleTag,
            ];

            $first = false;
            $cursor = Carbon::create($year, $month, 1)->addMonthNoOverflow();
        }

        return $rows;
    }

    /**
     * Anniversary expiry: the cycle ends on the activation day of the next
     * month, clamped to that month's last day.
     */
    private function anniversaryExpireDate(Carbon $activation, int $year, int $month): string
    {
        $expireYear = $year;
        $expireMonth = $month + 1;

        if ($expireMonth > 12) {
            $expireMonth = 1;
            $expireYear = $year + 1;
        }

        $expire = Carbon::create($expireYear, $expireMonth, 1);
        $finalDay = min($activation->day, $expire->daysInMonth);

        return Carbon::create($expireYear, $expireMonth, $finalDay)->toDateString();
    }
}
