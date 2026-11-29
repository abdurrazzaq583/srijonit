<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\SellingPackage;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoucherService
{
    public function generate(
        int $sellingPackageId,
        int $quantity,
        float $retailPrice,
        ?float $bulkPrice = null,
        string $batchName = '',
        ?int $routerId = null,
        ?int $createdBy = null,
        int $length = 10,
        string $charset = 'mixed',
        ?string $expiresAt = null
    ): array {
        $sellingPackage = SellingPackage::with('basePackage')->findOrFail($sellingPackageId);
        $basePackage = $sellingPackage->basePackage;
        $batchId = now()->timestamp.'-'.strtoupper(Str::random(5));
        $vouchers = [];

        DB::beginTransaction();

        try {
            for ($i = 0; $i < $quantity; $i++) {
                $voucher = Voucher::create([
                    'voucher_code' => $this->generateVoucherCode($length, $charset),
                    'scratch_code' => $this->generateScratchCode(),
                    'selling_package_id' => $sellingPackage->id,
                    'package_id' => $basePackage?->id,
                    'router_id' => $routerId ?: $sellingPackage->router_id,
                    'batch_id' => $batchId,
                    'price' => $retailPrice,
                    'bulk_price' => $bulkPrice,
                    'price_type' => 'retail',
                    'status' => 'available',
                    'expires_at' => $expiresAt,
                    'created_by' => $createdBy,
                    'notes' => "Batch: {$batchName}",
                ]);

                $vouchers[] = $voucher;
            }

            DB::commit();

            return [
                'success' => true,
                'batch_id' => $batchId,
                'batch_name' => $batchName,
                'count' => count($vouchers),
                'vouchers' => $vouchers,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function verify(string $code): array
    {
        $voucher = Voucher::where('voucher_code', $code)
            ->orWhere('scratch_code', $code)
            ->with(['package', 'sellingPackage.basePackage'])
            ->first();

        if (! $voucher) {
            return [
                'valid' => false,
                'message' => 'Voucher not found',
            ];
        }

        if ($voucher->status !== 'available') {
            return [
                'valid' => false,
                'message' => 'Voucher is '.$voucher->status,
            ];
        }

        if ($voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);

            return [
                'valid' => false,
                'message' => 'Voucher has expired',
            ];
        }

        $displayPackage = $voucher->sellingPackage ?? $voucher->package;

        return [
            'valid' => true,
            'voucher_id' => $voucher->id,
            'package_name' => $displayPackage->name ?? '',
            'package_price' => $voucher->price,
            'bulk_price' => $voucher->bulk_price,
            'duration' => $displayPackage?->getDurationText() ?? '',
        ];
    }

    public function redeem(string $code, int $clientId): array
    {
        $voucher = Voucher::where('voucher_code', $code)
            ->orWhere('scratch_code', $code)
            ->first();

        if (! $voucher) {
            return ['success' => false, 'message' => 'Voucher not found'];
        }

        if ($voucher->status !== 'available') {
            return ['success' => false, 'message' => 'Voucher is already '.$voucher->status];
        }

        if ($voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);

            return ['success' => false, 'message' => 'Voucher has expired'];
        }

        $client = Client::findOrFail($clientId);
        $package = Package::find($voucher->package_id);
        $sellingPackage = $voucher->sellingPackage ?? SellingPackage::find($voucher->selling_package_id);

        DB::beginTransaction();

        try {
            $voucher->update([
                'status' => 'used',
                'used_by' => $clientId,
                'used_at' => now(),
            ]);

            $expireAt = now()->addMinutes($package->duration_value ?? 1440);

            $client->update([
                'package_id' => $voucher->package_id,
                'selling_package_id' => $voucher->selling_package_id,
                'router_id' => $voucher->router_id,
                'hotspot_server' => $sellingPackage?->router?->hotspot_server,
                'voucher_id' => $voucher->id,
                'speed_profile' => $package->user_profile ?? null,
                'expire_at' => $expireAt,
                'status' => 'active',
            ]);

            if ($package) {
                $package->increment('total_sold');
                $package->increment('total_revenue', $voucher->price);
            }

            if ($sellingPackage) {
                $sellingPackage->increment('total_sold');
                $sellingPackage->increment('total_revenue', $voucher->price);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Voucher redeemed successfully',
                'package_name' => ($sellingPackage->name ?? $package->name) ?? '',
                'expire_at' => $expireAt->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function generateVoucherCode(int $length = 10, string $charset = 'mixed'): string
    {
        $sets = [
            'lower' => 'abcdefghijkmnpqrstuvwxyz',
            'upper' => 'ABCDEFGHJKMNPQRSTUVWXYZ',
            'mixed' => 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz0123456789',
            'digits' => '0123456789',
            'symbols' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@#$%&*',
        ];

        $chars = $sets[$charset] ?? $sets['mixed'];

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (Voucher::where('voucher_code', $code)->exists());

        return $code;
    }

    public function generateScratchCode(): string
    {
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';

        for ($i = 0; $i < 16; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
            if (($i + 1) % 4 === 0 && $i < 15) {
                $code .= '-';
            }
        }

        return $code;
    }

    public function getBatches(): array
    {
        return Voucher::select('batch_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('MAX(created_at) as created_at')
            ->selectRaw("SUM(CASE WHEN status = 'used' THEN 1 ELSE 0 END) as used_count")
            ->selectRaw("SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_count")
            ->whereNotNull('batch_id')
            ->groupBy('batch_id')
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }
}
