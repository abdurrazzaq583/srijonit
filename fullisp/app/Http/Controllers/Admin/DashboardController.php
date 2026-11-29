<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Expense;
use App\Models\HotspotActive;
use App\Models\Package;
use App\Models\Router;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Support\ConnectionMode;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function switchSide(Request $request)
    {
        $side = $request->input('side', 'hotspot');
        if (! in_array($side, ['hotspot', 'pppoe'])) {
            $side = 'hotspot';
        }

        session(['app_side' => $side]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['side' => $side, 'message' => 'Switched to '.ucfirst($side).' mode']);
        }

        return redirect()->route($side === 'pppoe' ? 'admin.pppoe.dashboard' : 'admin.dashboard')
            ->with('success', 'Switched to '.ucfirst($side).' mode');
    }

    public function index(Request $request)
    {
        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);

        $dateFrom = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->startOfMonth();
        $dateTo = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->endOfMonth();

        // Live state (not time-filtered)
        $activeQuery = Client::where('is_active', true)->where('status', 'active');
        $onlineQuery = HotspotActive::whereHas('client', fn ($q) => $q->where('is_active', true)->where('status', 'active'));

        $totalActive = (clone $activeQuery)->count();
        $totalOnline = (clone $onlineQuery)->count();

        // Time-filtered queries
        $revenueQuery = Transaction::where('status', 'completed')->whereBetween('created_at', [$dateFrom, $dateTo]);
        $voucherQuery = Voucher::where('status', '!=', 'available')->whereBetween('created_at', [$dateFrom, $dateTo]);
        $connectedQuery = HotspotActive::whereBetween('started_at', [$dateFrom, $dateTo]);
        $txQuery = Transaction::with('client', 'package')->whereBetween('created_at', [$dateFrom, $dateTo]);

        // Payment method breakdown (filtered)
        $paymentMethods = ['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation', 'sslcommerz', 'aamarpay', 'shurjopay', 'portwallet', 'moneybag', 'manual'];
        $paymentTotals = [];
        foreach ($paymentMethods as $pm) {
            $paymentTotals[$pm] = (clone $revenueQuery)->where('method', $pm)->sum('net_amount');
        }

        // Expense queries (filtered by month)
        $expenseQuery = Expense::whereBetween('expense_date', [$dateFrom, $dateTo]);
        $filteredExpense = (clone $expenseQuery)->sum('amount');

        // Will expire queries
        $expiringToday = Client::whereBetween('expire_at', [now()->startOfDay(), now()->endOfDay()]);
        $expiringTomorrow = Client::whereBetween('expire_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()]);
        $expiringWeek = Client::whereBetween('expire_at', [now()->startOfDay(), now()->endOfWeek()]);

        // Voucher overview
        $voucherOverview = [
            'total' => Voucher::count(),
            'available' => Voucher::where('status', 'available')->count(),
            'used' => Voucher::where('status', 'used')->count(),
            'expired' => Voucher::where('status', 'expired')->count(),
            'disabled' => Voucher::where('status', 'disabled')->count(),
            'sold' => Voucher::where('status', '!=', 'available')->count(),
        ];

        // Voucher sales
        $voucherSales = [
            'today' => Voucher::whereDate('created_at', today())->where('status', '!=', 'available')->count(),
            'yesterday' => Voucher::whereDate('created_at', today()->subDay())->where('status', '!=', 'available')->count(),
            'week' => Voucher::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->where('status', '!=', 'available')->count(),
            'month' => Voucher::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->where('status', '!=', 'available')->count(),
        ];

        // Income (today / week / year)
        $incomeToday = Transaction::where('status', 'completed')->whereDate('created_at', today())->sum('net_amount');
        $incomeWeek = Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('net_amount');
        $incomeYear = Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])->sum('net_amount');
        $incomeMonth = Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('net_amount');

        // Running month (always current month, unaffected by filter)
        $runningGross = (float) Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $runningExpense = (float) Expense::whereBetween('expense_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $runningNet = $runningGross - $runningExpense;

        // Series (last 6 months) for charts
        $customerGrowth = [];
        $voucherSalesSeries = [];
        $revenueSeries = [];
        $expenseSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = Carbon::now()->subMonths($i);
            $start = $m->copy()->startOfMonth();
            $end = $m->copy()->endOfMonth();
            $customerGrowth[] = [
                'label' => $m->format('M'),
                'count' => Client::whereBetween('created_at', [$start, $end])->count(),
            ];
            $voucherSalesSeries[] = [
                'label' => $m->format('M'),
                'count' => Voucher::whereBetween('created_at', [$start, $end])->where('status', '!=', 'available')->count(),
            ];
            $revenueSeries[] = [
                'label' => $m->format('M'),
                'total' => (float) Transaction::where('status', 'completed')->whereBetween('created_at', [$start, $end])->sum('net_amount'),
            ];
            $expenseSeries[] = [
                'label' => $m->format('M'),
                'total' => (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount'),
            ];
        }

        // Top selling packages
        $topPackages = Package::withCount('clients')
            ->withSum(['transactions' => function ($q) {
                $q->where('status', 'completed');
            }], 'net_amount')
            ->orderByDesc('transactions_sum_net_amount')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'users' => $p->clients_count,
                'revenue' => (float) ($p->transactions_sum_net_amount ?? 0),
                'sold' => $p->total_sold ?? 0,
            ])
            ->values()
            ->all();

        $stats = [
            // Payment method totals
            'payment_totals' => $paymentTotals,

            // Voucher overview
            'voucher_total' => $voucherOverview['total'],
            'voucher_available' => $voucherOverview['available'],
            'voucher_used' => $voucherOverview['used'],
            'voucher_expired' => $voucherOverview['expired'],
            'voucher_disabled' => $voucherOverview['disabled'],
            'voucher_sold_total' => $voucherOverview['sold'],

            // Voucher sales
            'voucher_sales_today' => $voucherSales['today'],
            'voucher_sales_yesterday' => $voucherSales['yesterday'],
            'voucher_sales_week' => $voucherSales['week'],
            'voucher_sales_month' => $voucherSales['month'],

            // Income overview
            'income_today' => $incomeToday,
            'income_week' => $incomeWeek,
            'income_year' => $incomeYear,
            'income_month' => $incomeMonth,

            // Running month (always current month, unaffected by filter)
            'running_gross' => $runningGross,
            'running_expense' => $runningExpense,
            'running_net' => $runningNet,

            // Chart series
            'customer_growth' => $customerGrowth,
            'voucher_sales_series' => $voucherSalesSeries,
            'revenue_series' => $revenueSeries,
            'expense_series' => $expenseSeries,
            'top_packages' => $topPackages,

            // Expense
            'today_expense' => Expense::whereDate('expense_date', today())->sum('amount'),
            'week_expense' => Expense::whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount'),
            'filtered_expense' => $filteredExpense,

            // Will expire
            'expire_today_total' => (clone $expiringToday)->count(),
            'expire_today_manual' => (clone $expiringToday)->where('registered_by', 'admin')->count(),
            'expire_today_self' => (clone $expiringToday)->where('registered_by', 'self')->count(),
            'expire_today_voucher' => (clone $expiringToday)->where('registered_by', 'voucher')->count(),
            'expire_tomorrow_total' => (clone $expiringTomorrow)->count(),
            'expire_tomorrow_manual' => (clone $expiringTomorrow)->where('registered_by', 'admin')->count(),
            'expire_tomorrow_self' => (clone $expiringTomorrow)->where('registered_by', 'self')->count(),
            'expire_tomorrow_voucher' => (clone $expiringTomorrow)->where('registered_by', 'voucher')->count(),
            'expire_week_total' => (clone $expiringWeek)->count(),
            'expire_week_manual' => (clone $expiringWeek)->where('registered_by', 'admin')->count(),
            'expire_week_self' => (clone $expiringWeek)->where('registered_by', 'self')->count(),
            'expire_week_voucher' => (clone $expiringWeek)->where('registered_by', 'voucher')->count(),

            // Live state
            'active_total' => $totalActive,
            'active_manual' => (clone $activeQuery)->where('registered_by', 'admin')->count(),
            'active_voucher' => (clone $activeQuery)->where('registered_by', 'voucher')->count(),
            'active_selfreg' => (clone $activeQuery)->where('registered_by', 'self')->count(),

            'inactive_manual' => Client::where('registered_by', 'admin')->where(function ($q) {
                $q->where('is_active', false)->orWhere('status', '!=', 'active');
            })->count(),

            'online_total' => $totalOnline,
            'online_manual' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'online_voucher' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'online_selfreg' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),

            'offline_total' => max($totalActive - $totalOnline, 0),
            'offline_manual' => max((clone $activeQuery)->where('registered_by', 'admin')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(), 0),
            'offline_voucher' => max((clone $activeQuery)->where('registered_by', 'voucher')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(), 0),
            'offline_selfreg' => max((clone $activeQuery)->where('registered_by', 'self')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(), 0),

            // Time-filtered (month)
            'filtered_gross' => (clone $revenueQuery)->sum('amount'),
            'filtered_revenue' => (clone $revenueQuery)->sum('net_amount'),
            'net_profit' => (clone $revenueQuery)->sum('amount') - $filteredExpense,
            'filtered_connections' => (clone $connectedQuery)->count(),
            'filtered_connected_manual' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'filtered_connected_voucher' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'filtered_connected_selfreg' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),
            'filtered_voucher_sold' => (clone $voucherQuery)->count(),
            'filtered_voucher_sold_today' => Voucher::whereDate('created_at', today())->where('status', '!=', 'available')->count(),
            'filtered_voucher_sold_week' => Voucher::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->where('status', '!=', 'available')->count(),

            // Self-registration transactions
            'filtered_selfreg' => (clone $txQuery)->where('type', 'self_registration')->where('status', 'completed')->count(),
            'selfreg_today' => Transaction::where('type', 'self_registration')->where('status', 'completed')->whereDate('created_at', today())->count(),
            'selfreg_week' => Transaction::where('type', 'self_registration')->where('status', 'completed')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),

            // Fix client (manual) registrations
            'filtered_fix' => Client::where('registered_by', 'admin')->whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'fix_today' => Client::where('registered_by', 'admin')->whereDate('created_at', today())->count(),
            'fix_week' => Client::where('registered_by', 'admin')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),

            // Today's connections
            'today_connections' => HotspotActive::whereDate('started_at', today())->count(),
            'today_connected_manual' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'today_connected_voucher' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'today_connected_selfreg' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),
        ];

        $recentTransactions = (clone $txQuery)->latest()->limit(10)->get();
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->latest()->get();

        $analyticsPeriod = $request->input('analytics_period', 'month');
        $analyticsMonths = max(1, min(24, (int) $request->input('analytics_months', 6)));
        $analyticsLabel = match ($analyticsPeriod) {
            '2m' => 'Last 2 Months overview',
            '3m' => 'Last 3 Months overview',
            '6m' => 'Last 6 Months overview',
            '1y' => 'Last Year overview',
            '2y' => 'Last 2 Years overview',
            'custom' => "Last {$analyticsMonths} Months overview",
            default => 'Running Month overview',
        };
        $analytics = $this->analyticsData($analyticsPeriod, $analyticsMonths);

        return view('admin.dashboard', compact(
            'stats',
            'recentTransactions',
            'routers',
            'selectedMonth',
            'selectedYear',
            'analytics',
            'analyticsPeriod',
            'analyticsMonths',
            'analyticsLabel'
        ));
    }

    private function analyticsData(string $period = 'month', int $customMonths = 6): array
    {
        $customMonths = max(1, min(24, $customMonths));

        [$start, $seriesMode, $months] = match ($period) {
            '2m' => [now()->subMonths(1)->startOfMonth(), 'month', 2],
            '3m' => [now()->subMonths(2)->startOfMonth(), 'month', 3],
            '6m' => [now()->subMonths(5)->startOfMonth(), 'month', 6],
            '1y' => [now()->subMonths(11)->startOfMonth(), 'month', 12],
            '2y' => [now()->subMonths(23)->startOfMonth(), 'month', 24],
            'custom' => [now()->subMonths($customMonths - 1)->startOfMonth(), 'month', $customMonths],
            default => [now()->startOfMonth(), 'day', 1],
        };
        $end = now();

        $revenueSeries = [];
        $expenseSeries = [];
        $profitSeries = [];
        $customerGrowth = [];
        $voucherSalesSeries = [];

        $buckets = [];
        if ($seriesMode === 'day') {
            for ($d = 1; $d <= now()->day; $d++) {
                $day = now()->copy()->startOfMonth()->addDays($d - 1);
                $buckets[] = [$day->copy()->startOfDay(), $day->copy()->endOfDay(), $day->format('d M')];
            }
        } else {
            for ($i = $months - 1; $i >= 0; $i--) {
                $m = now()->copy()->subMonths($i);
                $buckets[] = [$m->copy()->startOfMonth(), $m->copy()->endOfMonth(), $m->format('M Y')];
            }
        }

        foreach ($buckets as [$bStart, $bEnd, $label]) {
            $revenue = (float) Transaction::where('status', 'completed')
                ->whereBetween('created_at', [$bStart, $bEnd])
                ->sum('net_amount');
            $expense = (float) Expense::whereBetween('expense_date', [$bStart, $bEnd])
                ->sum('amount');

            $revenueSeries[] = ['label' => $label, 'total' => $revenue];
            $expenseSeries[] = ['label' => $label, 'total' => $expense];
            $profitSeries[] = ['label' => $label, 'total' => $revenue - $expense];

            $customerGrowth[] = [
                'label' => $label,
                'total' => Client::whereBetween('created_at', [$bStart, $bEnd])->count(),
                'manual' => Client::whereBetween('created_at', [$bStart, $bEnd])->where('registered_by', 'admin')->count(),
                'voucher' => Client::whereBetween('created_at', [$bStart, $bEnd])->where('registered_by', 'voucher')->count(),
                'self' => Client::whereBetween('created_at', [$bStart, $bEnd])->where('registered_by', 'self')->count(),
            ];

            $voucherSalesSeries[] = [
                'label' => $label,
                'sold' => Voucher::whereBetween('created_at', [$bStart, $bEnd])->where('status', '!=', 'available')->count(),
                'used' => Voucher::whereBetween('created_at', [$bStart, $bEnd])->where('status', 'used')->count(),
            ];
        }

        $topPackages = Package::withCount('clients')
            ->withSum(['transactions' => function ($q) use ($start, $end) {
                $q->where('status', 'completed')->whereBetween('created_at', [$start, $end]);
            }], 'net_amount')
            ->withSum(['transactions as sold_count' => function ($q) use ($start, $end) {
                $q->where('status', 'completed')->whereBetween('created_at', [$start, $end]);
            }], 'amount')
            ->orderByDesc('transactions_sum_net_amount')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'router' => $p->router->name ?? '—',
                'price' => (float) ($p->price ?? 0),
                'users' => $p->clients_count,
                'sold' => $p->sold_count ?? 0,
                'revenue' => (float) ($p->transactions_sum_net_amount ?? 0),
            ])
            ->values()
            ->all();

        $paymentMethods = ['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation', 'manual', 'voucher', 'cash', 'card'];
        $paymentBreakdown = [];
        $paymentTotal = 0;
        foreach ($paymentMethods as $pm) {
            $amount = (float) Transaction::where('status', 'completed')->where('method', $pm)
                ->whereBetween('created_at', [$start, $end])->sum('net_amount');
            $paymentBreakdown[] = ['method' => $pm, 'amount' => $amount];
            $paymentTotal += $amount;
        }

        return [
            'total_customers' => Client::whereBetween('created_at', [$start, $end])->count(),
            'total_revenue' => (float) Transaction::where('status', 'completed')->whereBetween('created_at', [$start, $end])->sum('net_amount'),
            'total_expense' => (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount'),
            'total_vouchers' => Voucher::whereBetween('created_at', [$start, $end])->count(),
            'sold_vouchers' => Voucher::whereBetween('created_at', [$start, $end])->where('status', '!=', 'available')->count(),
            'revenue_series' => $revenueSeries,
            'expense_series' => $expenseSeries,
            'profit_series' => $profitSeries,
            'customer_growth' => $customerGrowth,
            'voucher_sales_series' => $voucherSalesSeries,
            'top_packages' => $topPackages,
            'payment_breakdown' => $paymentBreakdown,
            'payment_total' => $paymentTotal,
        ];
    }

    public function stats(Request $request)
    {
        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);

        $dateFrom = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->startOfMonth();
        $dateTo = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->endOfMonth();

        $activeQuery = Client::where('is_active', true)->where('status', 'active');
        $onlineQuery = HotspotActive::whereHas('client', fn ($q) => $q->where('is_active', true)->where('status', 'active'));

        $totalActive = (clone $activeQuery)->count();
        $totalOnline = (clone $onlineQuery)->count();

        $revenueQuery = Transaction::where('status', 'completed')->whereBetween('created_at', [$dateFrom, $dateTo]);
        $voucherQuery = Voucher::where('status', '!=', 'available')->whereBetween('created_at', [$dateFrom, $dateTo]);
        $connectedQuery = HotspotActive::whereBetween('started_at', [$dateFrom, $dateTo]);

        $paymentMethods = ['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation', 'sslcommerz', 'aamarpay', 'shurjopay', 'portwallet', 'moneybag', 'manual'];
        $paymentTotals = [];
        foreach ($paymentMethods as $pm) {
            $paymentTotals[$pm] = (clone $revenueQuery)->where('method', $pm)->sum('net_amount');
        }

        $filteredExpense = Expense::whereBetween('expense_date', [$dateFrom, $dateTo])->sum('amount');

        // Running month (always current month, unaffected by filter)
        $runningGross = (float) Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $runningExpense = (float) Expense::whereBetween('expense_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $runningNet = $runningGross - $runningExpense;

        $expiringToday = Client::whereBetween('expire_at', [now()->startOfDay(), now()->endOfDay()]);
        $expiringTomorrow = Client::whereBetween('expire_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()]);
        $expiringWeek = Client::whereBetween('expire_at', [now()->startOfDay(), now()->endOfWeek()]);

        $voucherOverview = [
            'total' => Voucher::count(),
            'available' => Voucher::where('status', 'available')->count(),
            'used' => Voucher::where('status', 'used')->count(),
            'expired' => Voucher::where('status', 'expired')->count(),
            'disabled' => Voucher::where('status', 'disabled')->count(),
            'sold' => Voucher::where('status', '!=', 'available')->count(),
        ];

        $customerGrowth = [];
        $voucherSalesSeries = [];
        $revenueSeries = [];
        $expenseSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = Carbon::now()->subMonths($i);
            $start = $m->copy()->startOfMonth();
            $end = $m->copy()->endOfMonth();
            $customerGrowth[] = [
                'label' => $m->format('M'),
                'count' => Client::whereBetween('created_at', [$start, $end])->count(),
            ];
            $voucherSalesSeries[] = [
                'label' => $m->format('M'),
                'count' => Voucher::whereBetween('created_at', [$start, $end])->where('status', '!=', 'available')->count(),
            ];
            $revenueSeries[] = [
                'label' => $m->format('M'),
                'total' => (float) Transaction::where('status', 'completed')->whereBetween('created_at', [$start, $end])->sum('net_amount'),
            ];
            $expenseSeries[] = [
                'label' => $m->format('M'),
                'total' => (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount'),
            ];
        }

        $topPackages = Package::withCount('clients')
            ->withSum(['transactions' => function ($q) {
                $q->where('status', 'completed');
            }], 'net_amount')
            ->orderByDesc('transactions_sum_net_amount')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'users' => $p->clients_count,
                'revenue' => (float) ($p->transactions_sum_net_amount ?? 0),
                'sold' => $p->total_sold ?? 0,
            ])
            ->values()
            ->all();

        return response()->json([
            'today_expense' => Expense::whereDate('expense_date', today())->sum('amount'),
            'week_expense' => Expense::whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount'),
            'filtered_expense' => $filteredExpense,

            'voucher_total' => $voucherOverview['total'],
            'voucher_available' => $voucherOverview['available'],
            'voucher_used' => $voucherOverview['used'],
            'voucher_expired' => $voucherOverview['expired'],
            'voucher_disabled' => $voucherOverview['disabled'],
            'voucher_sold_total' => $voucherOverview['sold'],
            'voucher_sales_today' => Voucher::whereDate('created_at', today())->where('status', '!=', 'available')->count(),
            'voucher_sales_yesterday' => Voucher::whereDate('created_at', today()->subDay())->where('status', '!=', 'available')->count(),
            'voucher_sales_week' => Voucher::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->where('status', '!=', 'available')->count(),
            'voucher_sales_month' => Voucher::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->where('status', '!=', 'available')->count(),
            'income_today' => Transaction::where('status', 'completed')->whereDate('created_at', today())->sum('net_amount'),
            'income_week' => Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('net_amount'),
            'income_year' => Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])->sum('net_amount'),
            'income_month' => Transaction::where('status', 'completed')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('net_amount'),
            'running_gross' => $runningGross,
            'running_expense' => $runningExpense,
            'running_net' => $runningNet,
            'customer_growth' => $customerGrowth,
            'voucher_sales_series' => $voucherSalesSeries,
            'revenue_series' => $revenueSeries,
            'expense_series' => $expenseSeries,
            'top_packages' => $topPackages,

            'expire_today_total' => (clone $expiringToday)->count(),
            'expire_today_manual' => (clone $expiringToday)->where('registered_by', 'admin')->count(),
            'expire_today_self' => (clone $expiringToday)->where('registered_by', 'self')->count(),
            'expire_today_voucher' => (clone $expiringToday)->where('registered_by', 'voucher')->count(),
            'expire_tomorrow_total' => (clone $expiringTomorrow)->count(),
            'expire_tomorrow_manual' => (clone $expiringTomorrow)->where('registered_by', 'admin')->count(),
            'expire_tomorrow_self' => (clone $expiringTomorrow)->where('registered_by', 'self')->count(),
            'expire_tomorrow_voucher' => (clone $expiringTomorrow)->where('registered_by', 'voucher')->count(),
            'expire_week_total' => (clone $expiringWeek)->count(),
            'expire_week_manual' => (clone $expiringWeek)->where('registered_by', 'admin')->count(),
            'expire_week_self' => (clone $expiringWeek)->where('registered_by', 'self')->count(),
            'expire_week_voucher' => (clone $expiringWeek)->where('registered_by', 'voucher')->count(),

            'active_total' => $totalActive,
            'active_manual' => (clone $activeQuery)->where('registered_by', 'admin')->count(),
            'active_voucher' => (clone $activeQuery)->where('registered_by', 'voucher')->count(),
            'active_selfreg' => (clone $activeQuery)->where('registered_by', 'self')->count(),

            'inactive_manual' => Client::where('registered_by', 'admin')->where(function ($q) {
                $q->where('is_active', false)->orWhere('status', '!=', 'active');
            })->count(),

            'online_total' => $totalOnline,
            'online_manual' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'online_voucher' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'online_selfreg' => (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),

            'offline_total' => max($totalActive - $totalOnline, 0),
            'offline_manual' => max((clone $activeQuery)->where('registered_by', 'admin')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(), 0),
            'offline_voucher' => max((clone $activeQuery)->where('registered_by', 'voucher')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(), 0),
            'offline_selfreg' => max((clone $activeQuery)->where('registered_by', 'self')->count() - (clone $onlineQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(), 0),

            'filtered_revenue' => (clone $revenueQuery)->sum('net_amount'),
            'filtered_gross' => (clone $revenueQuery)->sum('amount'),
            'net_profit' => (clone $revenueQuery)->sum('amount') - $filteredExpense,
            'payment_totals' => $paymentTotals,
            'filtered_connections' => (clone $connectedQuery)->count(),
            'filtered_connected_manual' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'filtered_connected_voucher' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'filtered_connected_selfreg' => (clone $connectedQuery)->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),
            'filtered_voucher_sold' => (clone $voucherQuery)->count(),
            'filtered_voucher_sold_today' => Voucher::whereDate('created_at', today())->where('status', '!=', 'available')->count(),
            'filtered_voucher_sold_week' => Voucher::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->where('status', '!=', 'available')->count(),

            'filtered_selfreg' => Transaction::where('type', 'self_registration')->where('status', 'completed')->whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'selfreg_today' => Transaction::where('type', 'self_registration')->where('status', 'completed')->whereDate('created_at', today())->count(),
            'selfreg_week' => Transaction::where('type', 'self_registration')->where('status', 'completed')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),

            'filtered_fix' => Client::where('registered_by', 'admin')->whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'fix_today' => Client::where('registered_by', 'admin')->whereDate('created_at', today())->count(),
            'fix_week' => Client::where('registered_by', 'admin')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),

            'today_connections' => HotspotActive::whereDate('started_at', today())->count(),
            'today_connected_manual' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'admin'))->count(),
            'today_connected_voucher' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'voucher'))->count(),
            'today_connected_selfreg' => HotspotActive::whereDate('started_at', today())->whereHas('client', fn ($q) => $q->where('registered_by', 'self'))->count(),
        ]);
    }
}
