<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function show(Request $request): View
    {
        return view('track', [
            'order' => null,
            'input' => trim((string) $request->input('order', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'searched' => $request->hasAny(['order', 'phone']),
        ]);
    }

    public function lookup(Request $request): View
    {
        $data = $request->validate([
            'order' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:30'],
        ], [
            'order.required' => 'Enter your order number.',
            'phone.required' => 'Enter the phone number used for the order.',
        ]);

        $order = Order::query()
            ->with('items', 'histories')
            ->where('order_number', strtoupper(trim($data['order'])))
            ->where(function ($q) use ($data) {
                $q->where('phone', $data['phone'])
                    ->orWhere('phone', preg_replace('/\D/', '', $data['phone']));
            })
            ->first();

        return view('track', [
            'order' => $order,
            'input' => $data['order'],
            'phone' => $data['phone'],
            'searched' => true,
        ])->with('error', $order ? null : 'No order found with these details. Please check again.');
    }
}