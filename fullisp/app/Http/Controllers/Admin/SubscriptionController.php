<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SaBalance;
use App\Models\SuperSetting;
use App\Services\PaymentService;
use App\Services\SaasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    private SaasService $saas;

    public function __construct(SaasService $saas)
    {
        $this->saas = $saas;
    }

    private function paymentService(): PaymentService
    {
        $service = new PaymentService(static fn ($key, $default = null) => SuperSetting::get('sa_'.$key, $default));
        $service->callbackPrefix = 'sa.payment.callback';

        return $service;
    }

    public function index()
    {
        $admin = Auth::guard('admin')->user();
        $state = $this->saas->billingState($admin);

        $ps = $this->paymentService();
        $gateways = collect(['dgepay', 'eps', 'paystation'])
            ->filter(fn ($gw) => $ps->isEnabled($gw) && $ps->isConfigured($gw))
            ->values();

        $invoices = $admin->saInvoices()->orderByDesc('period_start')->limit(12)->get();
        $balances = $admin->saBalances()->orderByDesc('id')->limit(20)->get();

        return view('admin.subscription', compact('state', 'admin', 'gateways', 'invoices', 'balances'));
    }

    public function pay(Request $request)
    {
        $request->validate([
            'gateway' => 'required|in:dgepay,eps,paystation',
        ]);

        $admin = Auth::guard('admin')->user();
        $invoice = $this->saas->currentInvoice($admin);

        if (! $invoice || $invoice->status === 'paid') {
            return back()->with('error', 'No pending invoice to pay.');
        }

        $ps = $this->paymentService();
        $result = $ps->processPayment($request->gateway, (float) $invoice->amount, $invoice->invoice_no, $admin->phone ?? '');

        if (! empty($result['redirect_url'])) {
            return redirect($result['redirect_url']);
        }

        if ($result['success']) {
            return back()->with('success', 'Payment initiated. Please complete the payment.');
        }

        return back()->with('error', $result['message'] ?? 'Payment failed.');
    }

    public function recharge(Request $request)
    {
        $request->validate([
            'gateway' => 'required|in:dgepay,eps,paystation',
            'amount' => 'required|numeric|min:1',
        ]);

        $admin = Auth::guard('admin')->user();
        $reference = 'SA-TXN-'.strtoupper(uniqid());

        SaBalance::create([
            'admin_id' => $admin->id,
            'type' => 'credit',
            'amount' => $request->amount,
            'balance_after' => $admin->advance_balance,
            'reference' => $reference,
            'method' => $request->gateway,
            'status' => 'pending',
            'notes' => 'Advance recharge (pending payment)',
        ]);

        $ps = $this->paymentService();
        $result = $ps->processPayment($request->gateway, (float) $request->amount, $reference, $admin->phone ?? '');

        if (! empty($result['redirect_url'])) {
            return redirect($result['redirect_url']);
        }

        if ($result['success']) {
            return back()->with('success', 'Recharge initiated. Please complete the payment.');
        }

        $pending = SaBalance::where('reference', $reference)->where('status', 'pending')->first();
        $pending?->update(['status' => 'failed']);

        return back()->with('error', $result['message'] ?? 'Recharge failed.');
    }
}
