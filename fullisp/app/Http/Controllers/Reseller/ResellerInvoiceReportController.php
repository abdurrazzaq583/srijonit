<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\ClientInvoice;
use App\Models\Reseller;
use App\Models\SellingPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Invoice & income report with per-account profit summary, printable sheet and
 * CSV export (ported from the prototype's "Invoice Reports" page).
 */
class ResellerInvoiceReportController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();
        $branch = $reseller->branch();
        $branchIds = collect($branch)->pluck('id')->all();

        $filters = $this->filters($request);

        $invoices = $this->buildQuery($reseller, $branchIds, $filters)
            ->with(['client:id,username,phone,zone,reseller_id', 'client.reseller:id,full_name', 'sellingPackage:id,name'])
            ->latest('id')
            ->get();

        $totals = [
            'count' => $invoices->count(),
            'bill' => round((float) $invoices->sum('amount'), 2),
            'cost' => round((float) $invoices->sum('cost_amount'), 2),
        ];
        $totals['profit'] = round($totals['bill'] - $totals['cost'], 2);

        $summary = collect($branch)->map(function (Reseller $account) use ($invoices) {
            $own = $invoices->where('reseller_id', $account->id);
            $bill = (float) $own->sum('amount');
            $cost = (float) $own->sum('cost_amount');

            return [
                'id' => $account->id,
                'name' => $account->full_name,
                'tier' => $account->tierLabel(),
                'users' => $own->count(),
                'bill' => round($bill, 2),
                'cost' => round($cost, 2),
                'profit' => round($bill - $cost, 2),
                'balance' => (float) $account->balance,
            ];
        });

        $packages = SellingPackage::where('admin_id', $reseller->admin_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $zones = $invoices->pluck('client.zone')->filter()->unique()->sort()->values();

        return view('reseller.invoices.report', compact(
            'reseller',
            'invoices',
            'totals',
            'summary',
            'packages',
            'zones',
            'filters'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $reseller = Auth::guard('reseller')->user();
        $branchIds = collect($reseller->branch())->pluck('id')->all();
        $filters = $this->filters($request);

        $invoices = $this->buildQuery($reseller, $branchIds, $filters)
            ->with(['client:id,username,phone,zone', 'client.reseller:id,full_name', 'sellingPackage:id,name'])
            ->latest('id')
            ->get();

        $filename = 'invoice-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice No', 'Invoice Date', 'Expiry', 'Hotspot User', 'Zone', 'Package', 'Bill', 'Buy Cost', 'Profit', 'Created By', 'Payment', 'Status']);

            foreach ($invoices as $invoice) {
                fputcsv($out, [
                    $invoice->invoice_no,
                    $invoice->created_at?->format('Y-m-d H:i'),
                    $invoice->period_end?->format('Y-m-d H:i'),
                    $invoice->client?->username ?? '—',
                    $invoice->client?->zone ?? '—',
                    $invoice->sellingPackage?->name ?? '—',
                    number_format((float) $invoice->amount, 2, '.', ''),
                    number_format((float) $invoice->cost_amount, 2, '.', ''),
                    number_format((float) $invoice->profit, 2, '.', ''),
                    $invoice->client?->reseller?->full_name ?? '—',
                    ucfirst((string) $invoice->payment_method),
                    ucfirst((string) $invoice->status),
                ]);
            }

            fclose($out);
        }, $filename);
    }

    /**
     * @param  array<int>  $branchIds
     * @return \Illuminate\Database\Eloquent\Builder<ClientInvoice>
     */
    private function buildQuery(Reseller $reseller, array $branchIds, array $filters)
    {
        $query = ClientInvoice::query()
            ->where('admin_id', $reseller->admin_id)
            ->whereIn('reseller_id', $branchIds);

        if ($filters['tier'] === 'self') {
            $query->where('reseller_id', $reseller->id);
        } elseif ($filters['tier'] === 'sub') {
            $query->where('reseller_id', '!=', $reseller->id);
        }

        if ($filters['account'] !== 'all') {
            $query->where('reseller_id', $filters['account']);
        }

        if ($filters['package'] !== 'all') {
            $query->where('selling_package_id', $filters['package']);
        }

        if ($filters['method'] !== 'all') {
            $query->where('payment_method', $filters['method']);
        }

        if ($filters['zone'] !== 'all') {
            $query->whereHas('client', fn ($q) => $q->where('zone', $filters['zone']));
        }

        if ($filters['from']) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to']) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        if ($filters['keyword'] !== '') {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('invoice_no', 'like', '%'.$keyword.'%')
                    ->orWhereHas('client', function ($client) use ($keyword) {
                        $client->where('username', 'like', '%'.$keyword.'%')
                            ->orWhere('phone', 'like', '%'.$keyword.'%');
                    });
            });
        }

        return $query;
    }

    /**
     * @return array{tier: string, account: string|int, package: string|int, method: string, zone: string, keyword: string, from: ?string, to: ?string}
     */
    private function filters(Request $request): array
    {
        return [
            'tier' => (string) $request->input('tier', 'all'),
            'account' => $request->filled('account') ? (int) $request->input('account') : 'all',
            'package' => $request->filled('package') ? (int) $request->input('package') : 'all',
            'method' => (string) $request->input('method', 'all'),
            'zone' => (string) $request->input('zone', 'all'),
            'keyword' => trim((string) $request->input('keyword', '')),
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ];
    }
}
