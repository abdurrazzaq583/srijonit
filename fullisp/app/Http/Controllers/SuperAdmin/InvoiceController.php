<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SaInvoice;
use App\Services\SaasService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = SaInvoice::query()->with('admin');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $query->where('invoice_no', 'like', "%{$request->q}%");
        }

        $invoices = $query->orderByDesc('period_start')->paginate(15)->withQueryString();

        $totals = [
            'pending' => (float) SaInvoice::query()->where('status', 'pending')->sum('amount'),
            'paid' => (float) SaInvoice::query()->where('status', 'paid')->sum('amount'),
            'total' => (float) SaInvoice::query()->sum('amount'),
        ];

        return view('sa.invoices.index', compact('invoices', 'totals'));
    }

    public function extend(Request $request, int $id)
    {
        $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);

        $invoice = SaInvoice::query()->findOrFail($id);

        app(SaasService::class)->extendInvoice($invoice, (int) $request->days);

        return back()->with('success', "Invoice {$invoice->invoice_no} extended by {$request->days} day(s).");
    }

    public function markPaid(int $id)
    {
        $invoice = SaInvoice::query()->with('admin')->findOrFail($id);

        if ($invoice->status === 'paid') {
            return back()->with('error', 'Invoice is already paid.');
        }

        app(SaasService::class)->settleInvoice($invoice, 'manual', ['source' => 'super_admin_manual']);

        return back()->with('success', "Invoice {$invoice->invoice_no} marked as paid.");
    }

    public function cancel(int $id)
    {
        $invoice = SaInvoice::query()->findOrFail($id);

        if ($invoice->status === 'paid') {
            return back()->with('error', 'A paid invoice cannot be cancelled.');
        }

        $invoice->update(['status' => 'cancelled', 'notes' => trim(($invoice->notes ?: '').' Cancelled by super admin.')]);

        return back()->with('success', 'Invoice cancelled.');
    }
}
