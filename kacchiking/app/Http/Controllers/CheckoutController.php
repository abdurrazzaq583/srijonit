<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('checkout.preview')) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $preview = $request->session()->get('checkout.preview');
        $zones = DeliveryZone::query()->active()->ordered()->get();

        return view('checkout.show', compact('preview', 'zones'));
    }

    public function preview(Request $request): RedirectResponse
    {
        $priced = app(\App\Services\CartService::class)->price((array) $request->input('items', []));

        if ($priced['lines'] === []) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $request->session()->put('checkout.items', (array) $request->input('items', []));
        $request->session()->put('checkout.preview', [
            'subtotal' => $priced['subtotal'],
            'item_count' => $priced['item_count'],
        ]);

        return redirect()->route('checkout.show');
    }

    public function store(Request $request): RedirectResponse
    {
        $zones = DeliveryZone::query()->active()->pluck('type')->unique()->all();

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:10', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['nullable', 'string', 'max:120'],
            'delivery_zone' => ['required', Rule::in($zones ?: ['inside'])],
            'payment_method' => ['required', Rule::in(array_keys(Order::paymentMethods()))],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:60'],
            'save_address' => ['nullable', 'boolean'],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => 'Please accept the terms to place your order.',
            'phone.min' => 'Please enter a valid mobile number.',
        ]);

        $payload = (array) $request->session()->get('checkout.items', []);

        if ($payload === []) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        try {
            $order = $this->orders->place([
                'user_id' => $request->user()?->id,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'area' => $data['area'] ?? null,
                'delivery_zone' => $data['delivery_zone'],
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'coupon_code' => $data['coupon_code'] ?? null,
                'note' => $data['note'] ?? null,
            ], $payload);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->boolean('save_address') && $request->user()) {
            $request->user()->addresses()->updateOrCreate(
                ['address' => $data['address']],
                [
                    'label' => 'Home',
                    'name' => $data['customer_name'],
                    'phone' => $data['phone'],
                    'area' => $data['area'] ?? null,
                    'is_default' => true,
                ],
            );
        }

        $request->session()->forget(['checkout.items', 'checkout.preview']);

        return redirect()->route('order.success', $order)
            ->with('success', 'Order placed successfully!');
    }

    public function success(Order $order): View
    {
        $order->load('items', 'histories');

        return view('checkout.success', compact('order'));
    }
}