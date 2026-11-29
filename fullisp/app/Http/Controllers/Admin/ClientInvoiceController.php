<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientInvoice;
use App\Services\HotspotBillingService;
use App\Services\SmsService;
use Illuminate\Http\Request;

class ClientInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = ClientInvoice::with(['client', 'package', 'sellingPackage']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('username', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $invoices = $query->orderByDesc('period_start')->orderByDesc('id')->paginate(20)->withQueryString();

        $totals = [
            'draft' => (float) ClientInvoice::where('status', ClientInvoice::STATUS_DRAFT)->sum('amount'),
            'unpaid' => (float) ClientInvoice::where('status', ClientInvoice::STATUS_UNPAID)->sum('amount'),
            'paid' => (float) ClientInvoice::where('status', ClientInvoice::STATUS_PAID)->sum('paid_amount'),
        ];

        return view('admin.invoices.index', compact('invoices', 'totals'));
    }

    /**
     * Manual "run billing now": pre-bill due Fix clients and send reminders.
     */
    public function runNow(Request $request, SmsService $sms)
    {
        $service = new HotspotBillingService($sms, auth('admin')->id());

        $generated = $service->generateDueInvoices();
        $reminders = $service->sendDueReminders();

        $note = $sms->configured() ? '' : ' (SMS demo mode)';

        return back()->with('success', sprintf(
            'Billing run done. Drafts created: %d, issued: %d, reminders sent: %d%s.',
            $generated['created'],
            $generated['issued'],
            $reminders,
            $note,
        ));
    }
}
