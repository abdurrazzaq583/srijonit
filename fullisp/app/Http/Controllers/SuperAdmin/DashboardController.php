<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SaInvoice;
use App\Services\SaasService;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $admins = Admin::query()
            ->withoutGlobalScopes()
            ->withCount(['saInvoices' => function ($q) {
                $q->where('status', 'pending');
            }])
            ->orderBy('isp_id')
            ->get();

        $totalAdmins = $admins->count();
        $pendingApproval = $admins->where('approved', false)->count();
        $suspended = $admins->where('approved', true)->where('status', false)->count();
        $active = $admins->where('approved', true)->where('status', true)->count();

        $totalBilledThisMonth = (float) SaInvoice::query()
            ->whereBetween('period_start', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');

        $collectedThisMonth = (float) SaInvoice::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $unpaidTotal = (float) SaInvoice::query()
            ->where('status', 'pending')
            ->sum('amount');

        $monthlyRecurring = (float) Admin::query()->withoutGlobalScopes()->sum('monthly_fee');

        $adminRows = $admins->map(function (Admin $admin) {
            $clientsUsed = $admin->clientsCount();
            $state = (new SaasService)->billingState($admin);
            $invoice = $state['invoice'];

            return [
                'admin' => $admin,
                'clients_used' => $clientsUsed,
                'invoice' => $invoice,
                'billing_label' => $admin->billingLabel(),
                'overdue_count' => $admin->saInvoices->where('status', 'pending')->count(),
            ];
        });

        return view('sa.dashboard', compact(
            'totalAdmins',
            'pendingApproval',
            'suspended',
            'active',
            'totalBilledThisMonth',
            'collectedThisMonth',
            'unpaidTotal',
            'monthlyRecurring',
            'adminRows'
        ));
    }

    public function runBilling()
    {
        $result = app(SaasService::class)->runBilling();

        return back()->with('success', "Billing run completed. Invoices created: {$result['created']}, auto-settled from balance: {$result['settled']}.");
    }
}
