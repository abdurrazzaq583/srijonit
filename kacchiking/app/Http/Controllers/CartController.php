<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): View
    {
        $payload = $this->payloadFromRequest($request);

        $priced = $this->cart->price($payload);
        $deliveryInside = $this->cart->delivery('inside', $priced['subtotal']);
        $deliveryOutside = $this->cart->delivery('outside', $priced['subtotal']);

        return view('cart.index', compact('priced', 'deliveryInside', 'deliveryOutside'));
    }

    public function summary(Request $request): JsonResponse
    {
        $priced = $this->cart->price($this->payloadFromRequest($request));
        $zoneType = $request->input('zone') === 'outside' ? 'outside' : 'inside';
        $delivery = $this->cart->delivery($zoneType, $priced['subtotal']);
        $coupon = $this->cart->findCoupon($request->input('coupon'), $priced['subtotal']);

        $discount = $coupon ? $coupon->discountFor($priced['subtotal']) : 0;
        $total = max(0, $priced['subtotal'] - $discount + $delivery['fee']);

        return response()->json([
            'subtotal' => $priced['subtotal'],
            'discount' => $discount,
            'delivery_fee' => $delivery['fee'],
            'total' => round($total, 2),
            'item_count' => $priced['item_count'],
            'zone_label' => $delivery['label'],
            'zone_time' => $delivery['time'],
            'coupon_valid' => (bool) $coupon,
            'coupon_message' => $coupon ? $coupon->describe().' applied' : ($request->input('coupon') ? 'Invalid coupon' : null),
            'free_delivery' => $delivery['fee'] == 0,
            'free_delivery_min' => (float) config('shop.free_delivery_min'),
            'meets_minimum' => $priced['subtotal'] >= (float) config('shop.min_order'),
            'min_order' => (float) config('shop.min_order'),
        ]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $priced = $this->cart->price($this->payloadFromRequest($request));
        $code = trim((string) $request->input('code', ''));

        if ($code === '') {
            return response()->json(['valid' => false, 'message' => 'Enter a coupon code.'], 422);
        }

        $coupon = $this->cart->findCoupon($code, $priced['subtotal']);

        if (! $coupon) {
            return response()->json([
                'valid' => false,
                'message' => 'This coupon is invalid or does not apply to your cart.',
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'message' => $coupon->describe().' applied successfully.',
            'discount' => $coupon->discountFor($priced['subtotal']),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function payloadFromRequest(Request $request): array
    {
        $payload = $request->input('items');

        return is_array($payload) ? array_values($payload) : [];
    }
}