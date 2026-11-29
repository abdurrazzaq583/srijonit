<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Reseller;
use App\Models\ResellerBalance;
use App\Models\ResellerCommission;
use App\Models\ResellerRecharge;
use App\Models\SellingPackage;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResellerService
{
    public function creditBalance(Reseller $reseller, float $amount, string $reference, ?string $method = 'manual', ?int $createdBy = null, string $status = 'completed', bool $cascade = false): void
    {
        $targets = $cascade ? array_merge([$reseller], $reseller->ancestry()) : [$reseller];

        DB::transaction(function () use ($targets, $amount, $reference, $method, $createdBy, $status, $cascade) {
            foreach ($targets as $i => $target) {
                $balanceAfter = (float) $target->balance + $amount;

                $target->update(['balance' => $balanceAfter]);

                ResellerBalance::create([
                    'reseller_id' => $target->id,
                    'type' => 'credit',
                    'amount' => $amount,
                    'balance_after' => $balanceAfter,
                    'reference' => ($i === 0 ? $reference : 'SUB-'.$reference),
                    'method' => $method,
                    'status' => $status,
                    'notes' => $cascade && $i > 0 ? 'Sub-reseller refund credited' : 'Balance credited',
                    'created_by' => $createdBy,
                ]);
            }
        });
    }

    public function debitBalance(Reseller $reseller, float $amount, string $reference, ?string $method = 'auto', ?string $notes = null, ?int $createdBy = null, bool $cascade = true): bool
    {
        if ($amount <= 0) {
            return true;
        }

        $levels = $cascade ? array_merge([$reseller], $reseller->ancestry()) : [$reseller];

        $available = 0.0;
        foreach ($levels as $level) {
            $available += (float) $level->balance + (float) $level->credit_limit;
        }

        if ($available < $amount) {
            return false;
        }

        return DB::transaction(function () use ($levels, $amount, $reference, $method, $notes, $createdBy) {
            $remaining = $amount;
            $first = true;

            foreach ($levels as $level) {
                if ($remaining <= 0) {
                    break;
                }

                $levelAvailable = (float) $level->balance + (float) $level->credit_limit;
                $take = min($levelAvailable, $remaining);

                if ($take <= 0) {
                    continue;
                }

                $balanceAfter = (float) $level->balance - $take;

                $level->update(['balance' => $balanceAfter]);

                ResellerBalance::create([
                    'reseller_id' => $level->id,
                    'type' => 'debit',
                    'amount' => $take,
                    'balance_after' => $balanceAfter,
                    'reference' => $first ? $reference : 'SUB-'.$reference,
                    'method' => $method,
                    'status' => 'completed',
                    'notes' => $notes ?? ($first ? 'Balance debited' : 'Sub-reseller usage covered'),
                    'created_by' => $createdBy,
                ]);

                $remaining -= $take;
                $first = false;
            }

            return $remaining <= 0;
        });
    }

    public function calculateCommission(Reseller $reseller, SellingPackage $sellingPackage): array
    {
        $rule = ResellerCommission::where('reseller_id', $reseller->id)
            ->where('selling_package_id', $sellingPackage->id)
            ->where('status', true)
            ->first();

        if (! $rule) {
            $rule = ResellerCommission::where('reseller_id', null)
                ->where('admin_id', $reseller->admin_id)
                ->where('selling_package_id', $sellingPackage->id)
                ->where('status', true)
                ->first();
        }

        $packagePrice = (float) ($sellingPackage->price ?? $sellingPackage->basePackage?->price ?? 0);

        if ($rule) {
            if ($rule->commission_mode === 'fixed') {
                return [
                    'mode' => 'fixed',
                    'admin_share' => (float) $rule->admin_share,
                    'reseller_share' => $packagePrice - (float) $rule->admin_share,
                ];
            }

            $adminAmount = round($packagePrice * (float) $rule->admin_share / 100, 2);
            $resellerAmount = $packagePrice - $adminAmount;

            return [
                'mode' => 'percentage',
                'admin_share' => (float) $rule->admin_share,
                'reseller_share' => (float) $rule->reseller_share,
                'admin_amount' => $adminAmount,
                'reseller_amount' => $resellerAmount,
            ];
        }

        $admin = $reseller->admin;
        $adminShare = (float) ($admin->default_admin_share ?? 50);
        $resellerShare = (float) ($admin->default_reseller_share ?? 50);
        $mode = $admin->reseller_commission_mode ?? 'percentage';

        if ($mode === 'fixed') {
            return [
                'mode' => 'fixed',
                'admin_share' => $adminShare,
                'reseller_share' => $packagePrice - $adminShare,
            ];
        }

        $adminAmount = round($packagePrice * $adminShare / 100, 2);
        $resellerAmount = $packagePrice - $adminAmount;

        return [
            'mode' => 'percentage',
            'admin_share' => $adminShare,
            'reseller_share' => $resellerShare,
            'admin_amount' => $adminAmount,
            'reseller_amount' => $resellerAmount,
        ];
    }

    public function getResellerCost(Reseller $reseller, SellingPackage $sellingPackage): float
    {
        $commission = $this->calculateCommission($reseller, $sellingPackage);

        if ($commission['mode'] === 'fixed') {
            return (float) $commission['admin_share'];
        }

        return (float) ($commission['admin_amount'] ?? 0);
    }

    public function onClientActivated(Client $client): bool
    {
        if (! $client->reseller_id || ! $client->selling_package_id) {
            return true;
        }

        $reseller = Reseller::find($client->reseller_id);
        if (! $reseller || ! $reseller->status) {
            return false;
        }

        $sellingPackage = SellingPackage::find($client->selling_package_id);
        if (! $sellingPackage) {
            return false;
        }

        $cost = $this->getResellerCost($reseller, $sellingPackage);

        if ($cost <= 0) {
            return true;
        }

        return DB::transaction(function () use ($reseller, $client, $sellingPackage, $cost) {
            $success = $this->debitBalance(
                $reseller,
                $cost,
                'CLIENT-'.$client->client_id,
                'auto',
                'Auto-deducted for client activation: '.$client->username
            );

            if (! $success) {
                return false;
            }

            $commission = $this->calculateCommission($reseller, $sellingPackage);

            Transaction::create([
                'admin_id' => $reseller->admin_id,
                'reseller_id' => $reseller->id,
                'client_id' => $client->id,
                'type' => 'package_purchase',
                'method' => 'manual',
                'amount' => (float) $sellingPackage->price,
                'fee' => 0,
                'net_amount' => (float) $sellingPackage->price,
                'selling_package_id' => $sellingPackage->id,
                'commission_amount' => $cost,
                'status' => 'completed',
                'notes' => 'Reseller commission deducted',
            ]);

            return true;
        });
    }

    public function getCommissionRules(?Reseller $reseller, int $adminId): Collection
    {
        $packageIds = SellingPackage::where('admin_id', $adminId)
            ->where('status', true)
            ->pluck('id');

        $rules = ResellerCommission::whereIn('selling_package_id', $packageIds)
            ->when($reseller, fn ($q) => $q->where(function ($q2) use ($reseller) {
                $q2->where('reseller_id', $reseller->id)
                    ->orWhereNull('reseller_id');
            }))
            ->with('sellingPackage.basePackage')
            ->get();

        return $rules;
    }

    public function setCommission(?Reseller $reseller, int $adminId, int $sellingPackageId, string $mode, float $adminShare, float $resellerShare): ResellerCommission
    {
        return ResellerCommission::updateOrCreate(
            [
                'reseller_id' => $reseller?->id,
                'admin_id' => $adminId,
                'selling_package_id' => $sellingPackageId,
            ],
            [
                'commission_mode' => $mode,
                'admin_share' => $adminShare,
                'reseller_share' => $resellerShare,
                'status' => true,
            ]
        );
    }

    public function resellerCount(Admin $admin): int
    {
        return Reseller::where('admin_id', $admin->id)->count();
    }

    /**
     * Move balance from one reseller account to a direct child (sub-reseller).
     * The sender is debited immediately (own balance only, no ancestor cascade)
     * and an already-approved recharge record is stored for the audit trail.
     */
    public function transferBalance(Reseller $from, Reseller $to, float $amount, ?int $createdBy = null, ?string $note = null): ResellerRecharge
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Transfer amount must be greater than zero.');
        }

        if ((float) $from->balance + (float) $from->credit_limit < $amount) {
            throw new \RuntimeException('Insufficient balance to transfer ৳'.number_format($amount, 2).'.');
        }

        return DB::transaction(function () use ($from, $to, $amount, $createdBy, $note) {
            $reference = 'RS-TRF-'.strtoupper(uniqid());

            $this->debitBalance($from, $amount, $reference, 'transfer', $note ?: 'Balance transferred to '.$to->full_name, $createdBy, false);
            $this->creditBalance($to, $amount, $reference, 'transfer', $createdBy);

            return ResellerRecharge::create([
                'admin_id' => $from->admin_id,
                'reseller_id' => $to->id,
                'approver_id' => $from->id,
                'amount' => $amount,
                'method' => 'Direct Transfer',
                'sender' => $from->full_name,
                'trx_id' => $reference,
                'status' => ResellerRecharge::STATUS_APPROVED,
                'notes' => $note ?: 'Direct balance transfer from '.$from->full_name,
                'approved_at' => now(),
                'created_by' => $createdBy ?? $from->id,
            ]);
        });
    }

    /**
     * Approve a pending recharge. A parent reseller pays from their own balance;
     * the ISP admin approval simply credits the requester.
     */
    public function approveRecharge(ResellerRecharge $recharge, ?Reseller $approver = null, ?int $adminId = null): void
    {
        if (! $recharge->isPending()) {
            throw new \RuntimeException('This recharge request is already '.$recharge->status.'.');
        }

        DB::transaction(function () use ($recharge, $approver, $adminId) {
            $amount = (float) $recharge->amount;
            $requester = $recharge->reseller;

            if (! $requester) {
                throw new \RuntimeException('Recharge requester no longer exists.');
            }

            $reference = 'RCG-'.$recharge->id;

            if ($approver) {
                if ((float) $approver->balance + (float) $approver->credit_limit < $amount) {
                    throw new \RuntimeException('Insufficient balance to approve ৳'.number_format($amount, 2).'.');
                }

                $this->debitBalance($approver, $amount, $reference, 'recharge-approval', 'Recharge approved for '.$requester->full_name, $adminId, false);
            }

            $this->creditBalance($requester, $amount, $reference, $recharge->method ?: 'bkash', $adminId ?? $approver?->id);

            $recharge->update([
                'status' => ResellerRecharge::STATUS_APPROVED,
                'approved_at' => now(),
            ]);
        });
    }

    public function rejectRecharge(ResellerRecharge $recharge, ?string $note = null): void
    {
        if (! $recharge->isPending()) {
            throw new \RuntimeException('This recharge request is already '.$recharge->status.'.');
        }

        $recharge->update([
            'status' => ResellerRecharge::STATUS_REJECTED,
            'notes' => trim(($recharge->notes ? $recharge->notes.' — ' : '').($note ?: 'Rejected')),
        ]);
    }
}
