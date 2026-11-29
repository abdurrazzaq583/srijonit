<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Subscriber;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        $revenue = fn () => Order::query()->where('status', '!=', Order::STATUS_CANCELLED);

        $stats = [
            'today_orders' => Order::query()->whereDate('created_at', $today)->count(),
            'today_revenue' => $revenue()->whereDate('created_at', $today)->sum('total'),
            'pending_orders' => Order::query()->where('status', Order::STATUS_PENDING)->count(),
            'cooking_orders' => Order::query()->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_COOKING])->count(),
            'on_the_way' => Order::query()->where('status', Order::STATUS_ON_THE_WAY)->count(),
            'delivered_today' => Order::query()->where('status', Order::STATUS_DELIVERED)->whereDate('delivered_at', $today)->count(),
            'total_orders' => Order::query()->count(),
            'total_revenue' => $revenue()->sum('total'),
            'products' => Product::query()->count(),
            'available_products' => Product::query()->active()->count(),
            'out_of_stock' => Product::query()->where('is_active', true)->where('is_available', false)->count(),
            'customers' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
            'riders' => User::query()->where('role', User::ROLE_RIDER)->where('is_active', true)->count(),
            'reviews_pending' => Review::query()->where('is_approved', false)->count(),
            'unread_messages' => ContactMessage::query()->where('is_read', false)->count(),
            'subscribers' => Subscriber::query()->count(),
        ];

        $chart = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
                'orders' => Order::query()->whereDate('created_at', $date)->count(),
                'revenue' => (float) Order::query()
                    ->whereDate('created_at', $date)
                    ->where('status', '!=', Order::STATUS_CANCELLED)
                    ->sum('total'),
            ];
        });

        $recentOrders = Order::query()->with('items')->latest()->limit(10)->get();

        $topProducts = Product::query()
            ->active()
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $lowStock = Product::query()
            ->where('is_available', false)
            ->where('is_active', true)
            ->latest()
            ->limit(6)
            ->get();

        $statusCounts = collect(Order::statuses())->mapWithKeys(fn ($label, $key) => [
            $key => Order::query()->where('status', $key)->count(),
        ]);

        $categoryCounts = Category::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->ordered()
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'chart',
            'recentOrders',
            'topProducts',
            'lowStock',
            'statusCounts',
            'categoryCounts'
        ));
    }
}