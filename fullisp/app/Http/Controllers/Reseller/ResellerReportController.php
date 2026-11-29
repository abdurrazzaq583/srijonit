<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ResellerReportController extends Controller
{
    public function index(Request $request)
    {
        $reseller = auth('reseller')->user();
        $clientIds = Client::where('reseller_id', $reseller->id)->pluck('id');

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $rechargeQuery = Transaction::with(['client', 'package'])
            ->whereIn('client_id', $clientIds)
            ->whereIn('type', ['recharge']);

        $sellQuery = Transaction::with(['client', 'package', 'sellingPackage'])
            ->whereIn('client_id', $clientIds)
            ->whereIn('type', ['package_purchase', 'recharge', 'self_registration']);

        if ($dateFrom) {
            $rechargeQuery->whereDate('created_at', '>=', $dateFrom);
            $sellQuery->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $rechargeQuery->whereDate('created_at', '<=', $dateTo);
            $sellQuery->whereDate('created_at', '<=', $dateTo);
        }

        $recharges = (clone $rechargeQuery)->latest()->paginate(15)->withQueryString();
        $sells = (clone $sellQuery)->latest()->paginate(15)->withQueryString();

        $rechargesTotal = (float) (clone $rechargeQuery)->where('status', 'completed')->sum('net_amount');
        $sellsTotal = (float) (clone $sellQuery)->where('status', 'completed')->sum('net_amount');

        $totalClients = Client::where('reseller_id', $reseller->id)->count();
        $activeClients = Client::where('reseller_id', $reseller->id)->where('status', 'active')->count();

        return view('reseller.reports.index', compact(
            'recharges',
            'sells',
            'rechargesTotal',
            'sellsTotal',
            'totalClients',
            'activeClients'
        ));
    }
}
