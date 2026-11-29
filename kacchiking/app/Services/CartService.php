<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CartService
{
    /**
     * Validate and price the cart payload coming from the browser.
     *
     * @param  array<int, array<string, mixed>>  $payload
     * @return array{lines: array<int, array<string, mixed>>, subtotal: float, item_count: int}
     */
    public function price(array $payload): array
    {
        $lines = [];
        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($payload as $row) {
            $product = Product::query()
                ->with('addons')
                ->find($row['product_id'] ?? null);

            if (! $product || ! $product->is_active || ! $product->is_available) {
                continue;
            }

            $qty = max(1, min(50, (int) ($row['qty'] ?? 1)));

            $addonIndex = [];
            $addonTotal = 0.0;

            foreach ((array) ($row['addons'] ?? []) as $addonRow) {
                $addon = $product->addons->firstWhere('id', $addonRow['id'] ?? null);

                if (! $addon || ! $addon->is_active) {
                    continue;
                }

                $addonQty = max(1, min(10, (int) ($addonRow['qty'] ?? 1)));
                $addonIndex[] = [
                    'id' => $addon->id,
                    'name' => $addon->name,
                    'price' => (float) $addon->price,
                    'qty' => $addonQty,
                ];
                $addonTotal += (float) $addon->price * $addonQty;
            }

            $unitPrice = $product->final_price;
            $lineTotal = ($unitPrice + $addonTotal) * $qty;

            $subtotal += $lineTotal;
            $itemCount += $qty;

            $lines[] = [
                'product' => $product,
                'variant' => isset($row['variant']) ? Str::limit((string) $row['variant'], 60) : null,
                'unit_price' => $unitPrice,
                'addons_total' => round($addonTotal, 2),
                'addons' => $addonIndex,
                'qty' => $qty,
                'line_total' => round($lineTotal, 2),
            ];
        }

        return [
            'lines' => $lines,
            'subtotal' => round($subtotal, 2),
            'item_count' => $itemCount,
        ];
    }

    /**
     * @return array{fee: float, zone: string, time: string, label: string}
     */
    public function delivery(string $zoneType, float $subtotal): array
    {
        $zone = DeliveryZone::query()
            ->active()
            ->where('type', $zoneType)
            ->orderBy('sort_order')
            ->first();

        $fee = $zone ? (float) $zone->delivery_fee : ($zoneType === 'inside'
            ? (float) config('shop.delivery_fee_inside')
            : (float) config('shop.delivery_fee_outside'));

        $freeMinimum = (float) config('shop.free_delivery_min');

        if ($subtotal >= $freeMinimum) {
            $fee = 0.0;
        }

        return [
            'fee' => round($fee, 2),
            'zone' => $zoneType,
            'time' => $zone?->estimated_time ?? ($zoneType === 'inside'
                ? config('shop.delivery_time_inside')
                : config('shop.delivery_time_outside')),
            'label' => $zone?->name ?? ($zoneType === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka'),
        ];
    }

    public function findCoupon(?string $code, float $subtotal): ?Coupon
    {
        if (! $code) {
            return null;
        }

        $coupon = Coupon::query()
            ->active()
            ->whereRaw('UPPER(code) = ?', [Str::upper(trim($code))])
            ->first();

        if (! $coupon || ! $coupon->isValid()) {
            return null;
        }

        if ($coupon->discountFor($subtotal) <= 0) {
            return null;
        }

        return $coupon;
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = config('shop.order_prefix') . now()->format('ymd') . strtoupper(Str::random(4));
        } while (DB::table('orders')->where('order_number', $number)->exists());

        return $number;
    }

    public function assertMinimum(float $subtotal): void
    {
        $minimum = (float) config('shop.min_order');

        if ($subtotal < $minimum) {
            throw new RuntimeException(
                'Minimum order '.config('shop.currency').number_format($minimum, 0).' required.'
            );
        }
    }
}