<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\AccessPoint;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\ResellerRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerDashboardController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $branch = $reseller->branch();
        $branchIds = collect($branch)->pluck('id')->all();

        $totalClients = Client::whereIn('reseller_id', $branchIds)->count();
        $activeClients = Client::whereIn('reseller_id', $branchIds)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expire_at')->orWhere('expire_at', '>', now()))
            ->count();
        $totalBalance = (float) $reseller->balance;

        $recentTransactions = $reseller->balances()->latest()->limit(10)->get();

        $totalCredited = $reseller->balances()->where('type', 'credit')->where('status', 'completed')->sum('amount');
        $totalDebited = $reseller->balances()->where('type', 'debit')->where('status', 'completed')->sum('amount');

        $recentClients = Client::whereIn('reseller_id', $branchIds)
            ->with(['package', 'router', 'reseller:id,full_name'])
            ->latest('id')
            ->limit(5)
            ->get();

        $invoices = ClientInvoice::whereIn('reseller_id', $branchIds);
        $salesTotal = (float) (clone $invoices)->sum('amount');
        $costTotal = (float) (clone $invoices)->sum('cost_amount');
        $usersSold = (clone $invoices)->count();

        $accessPoints = AccessPoint::where('admin_id', $reseller->admin_id)
            ->whereIn('reseller_id', $branchIds);
        $apOnline = (clone $accessPoints)->where('status', 'online')->count();
        $apTotal = (clone $accessPoints)->count();

        $pendingToApprove = $reseller->approvals()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->count();
        $pendingMyRequests = $reseller->recharges()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->count();

        $rows = collect($branch)->map(function ($account) {
            $account->setAttribute('users_sold', ClientInvoice::where('reseller_id', $account->id)->count());
            $account->setAttribute('sales_bill', (float) ClientInvoice::where('reseller_id', $account->id)->sum('amount'));
            $account->setAttribute('buy_cost', (float) ClientInvoice::where('reseller_id', $account->id)->sum('cost_amount'));
            $account->setAttribute('net_profit', round($account->sales_bill - $account->buy_cost, 2));
            $account->setAttribute('tier_label', $account->tierLabel());

            return $account;
        });

        $recentInvoices = ClientInvoice::whereIn('reseller_id', $branchIds)
            ->with(['client:id,username,zone,phone', 'sellingPackage:id,name'])
            ->latest('id')
            ->limit(6)
            ->get();

        return view('reseller.dashboard', compact(
            'reseller',
            'totalClients',
            'activeClients',
            'totalBalance',
            'recentTransactions',
            'totalCredited',
            'totalDebited',
            'recentClients',
            'salesTotal',
            'costTotal',
            'usersSold',
            'apOnline',
            'apTotal',
            'pendingToApprove',
            'pendingMyRequests',
            'rows',
            'recentInvoices'
        ));
    }
}
