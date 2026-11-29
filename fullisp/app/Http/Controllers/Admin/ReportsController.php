<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $billQuery = Expense::with('category');
        $rechargeQuery = Transaction::with(['client', 'package'])->where('type', 'recharge');
        $sellQuery = Transaction::with(['client', 'package', 'sellingPackage', 'voucher'])
            ->whereIn('type', ['package_purchase', 'self_registration']);

        if ($dateFrom) {
            $billQuery->whereDate('expense_date', '>=', $dateFrom);
            $rechargeQuery->whereDate('created_at', '>=', $dateFrom);
            $sellQuery->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $billQuery->whereDate('expense_date', '<=', $dateTo);
            $rechargeQuery->whereDate('created_at', '<=', $dateTo);
            $sellQuery->whereDate('created_at', '<=', $dateTo);
        }

        $bills = (clone $billQuery)->latest('expense_date')->latest('id')->paginate(15)->withQueryString();
        $recharges = (clone $rechargeQuery)->latest()->paginate(15)->withQueryString();
        $sells = (clone $sellQuery)->latest()->paginate(15)->withQueryString();

        $billsTotal = (float) (clone $billQuery)->sum('amount');
        $rechargesTotal = (float) (clone $rechargeQuery)->where('status', 'completed')->sum('net_amount');
        $sellsTotal = (float) (clone $sellQuery)->where('status', 'completed')->sum('net_amount');

        return view('admin.reports.index', compact(
            'bills',
            'recharges',
            'sells',
            'billsTotal',
            'rechargesTotal',
            'sellsTotal'
        ));
    }
}
