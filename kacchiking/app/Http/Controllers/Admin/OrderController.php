<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $query = Order::query()->with('items', 'user');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));

            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%");
            });
        }

        if ($request->filled('payment')) {
            $query->where('payment_method', $request->string('payment'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', Carbon::parse($request->input('from')));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', Carbon::parse($request->input('to')));
        }

        if ($request->boolean('unseen')) {
            $query->where('is_seen', false);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $counts = collect(Order::statuses())->mapWithKeys(fn ($label, $key) => [
            $key => Order::query()->where('status', $key)->count(),
        ]);

        return view('admin.orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order): View
    {
        $order->load('items', 'histories.author', 'user', 'rider');

        $this->orders->markSeen($order);

        return view('admin.orders.show', [
            'order' => $order->fresh('items', 'histories.author', 'user', 'rider'),
            'riders' => User::query()->where('role', User::ROLE_RIDER)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! array_key_exists($data['status'], Order::statuses())) {
            return back()->with('error', 'Invalid status.');
        }

        if ($order->status === $data['status']) {
            return back()->with('info', 'Status unchanged.');
        }

        $this->orders->updateStatus($order, $data['status'], $data['note'] ?? null, $request->user()->id);

        return back()->with('success', 'Order status updated to '.Order::statuses()[$data['status']].'.');
    }

    public function quickUpdate(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['status' => ['required', 'string']]);

        $status = (string) $request->input('status');

        if (! array_key_exists($status, Order::statuses())) {
            return back()->with('error', 'Invalid status.');
        }

        $this->orders->updateStatus($order, $status, 'Quick update from dashboard.', $request->user()->id);

        return back()->with('success', 'Order #'.$order->order_number.' updated.');
    }

    public function assignRider(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'rider_id' => ['nullable', 'exists:users,id'],
        ]);

        $order->update(['rider_id' => $data['rider_id'] ?: null]);

        return back()->with('success', 'Delivery rider assigned.');
    }

    public function updatePayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_status' => ['required', 'string', 'in:pending,paid,failed,refunded'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
        ]);

        $order->update($data + [
            'paid_at' => $data['payment_status'] === 'paid' ? ($order->paid_at ?? now()) : null,
        ]);

        return back()->with('success', 'Payment status updated.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted.');
    }

    public function print(Order $order): View
    {
        $order->load('items');

        return view('admin.orders.print', compact('order'));
    }
}