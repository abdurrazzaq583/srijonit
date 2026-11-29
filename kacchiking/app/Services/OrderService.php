<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly CartService $cart) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function place(array $data, array $cartPayload): Order
    {
        $priced = $this->cart->price($cartPayload);

        if ($priced['lines'] === []) {
            throw new \RuntimeException('Your cart is empty.');
        }

        $this->cart->assertMinimum($priced['subtotal']);

        $zoneType = ($data['delivery_zone'] ?? 'inside') === 'outside' ? 'outside' : 'inside';
        $delivery = $this->cart->delivery($zoneType, $priced['subtotal']);
        $coupon = $this->cart->findCoupon($data['coupon_code'] ?? null, $priced['subtotal']);
        $discount = $coupon ? $coupon->discountFor($priced['subtotal']) : 0.0;
        $total = max(0, $priced['subtotal'] - $discount + $delivery['fee']);

        return DB::transaction(function () use ($data, $priced, $delivery, $coupon, $discount, $total, $zoneType) {
            $order = Order::create([
                'order_number' => $this->cart->generateOrderNumber(),
                'user_id' => $data['user_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'area' => $data['area'] ?? null,
                'delivery_zone' => $zoneType,
                'subtotal' => $priced['subtotal'],
                'discount' => $discount,
                'delivery_fee' => $delivery['fee'],
                'total' => round($total, 2),
                'coupon_code' => $coupon?->code,
                'payment_method' => $data['payment_method'] ?? Order::PAYMENT_COD,
                'payment_status' => ($data['payment_method'] ?? Order::PAYMENT_COD) === Order::PAYMENT_COD
                    ? 'pending'
                    : 'pending',
                'payment_reference' => $data['payment_reference'] ?? null,
                'status' => Order::STATUS_PENDING,
                'note' => $data['note'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($priced['lines'] as $line) {
                /** @var Product $product */
                $product = $line['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variant' => $line['variant'],
                    'unit_price' => $line['unit_price'],
                    'qty' => $line['qty'],
                    'addons_total' => $line['addons_total'],
                    'line_total' => $line['line_total'],
                    'addons' => $line['addons'],
                ]);

                $product->increment('sold', $line['qty']);
            }

            if ($coupon) {
                $coupon->increment('used_count');
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'created_by' => $data['user_id'] ?? null,
                'status' => Order::STATUS_PENDING,
                'label' => 'Order Received',
                'note' => 'Order placed by customer.',
            ]);

            return $order->load('items');
        });
    }

    public function updateStatus(Order $order, string $status, ?string $note = null, ?int $actorId = null): Order
    {
        DB::transaction(function () use ($order, $status, $note, $actorId) {
            $order->status = $status;

            $stampColumn = match ($status) {
                Order::STATUS_CONFIRMED => 'confirmed_at',
                Order::STATUS_COOKING => 'cooking_at',
                Order::STATUS_ON_THE_WAY => 'dispatched_at',
                Order::STATUS_DELIVERED => 'delivered_at',
                Order::STATUS_CANCELLED => 'cancelled_at',
                default => null,
            };

            if ($stampColumn) {
                $order->{$stampColumn} = now();
            }

            if ($status === Order::STATUS_DELIVERED && $order->payment_method === Order::PAYMENT_COD) {
                $order->payment_status = 'paid';
                $order->paid_at = now();
            }

            if ($status === Order::STATUS_CANCELLED) {
                foreach ($order->items as $item) {
                    if ($item->product) {
                        $item->product->where('sold', '>=', $item->qty)
                            ->decrement('sold', $item->qty);
                    }
                }
            }

            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'created_by' => $actorId,
                'status' => $status,
                'label' => Order::statuses()[$status] ?? null,
                'note' => $note,
            ]);
        });

        return $order->fresh('items', 'histories');
    }

    public function markSeen(Order $order): void
    {
        $order->update(['is_seen' => true]);
    }
}