<?php

namespace App\Http\Controllers\SelfCare;

use App\Http\Controllers\Controller;
use App\Models\PppoeInvoice;
use App\Models\PppoeSelfCareRequest;
use App\Models\PppoeSupportTicket;
use App\Models\PppoeUser;
use App\Models\Transaction;
use App\Services\PaymentService;
use App\Services\SelfCareService;
use App\Support\SelfCareSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SelfCareController extends Controller
{
    public function __construct(
        private SelfCareService $service,
        private PaymentService $paymentService,
    ) {}

    public function dashboard()
    {
        if (! SelfCareSettings::enabled()) {
            Auth::guard('pppoe')->logout();

            return response()->view('selfcare.disabled');
        }

        return view('selfcare.dashboard', [
            'state' => $this->service->state($this->user()),
        ]);
    }

    /**
     * Polling endpoint: refreshes live session data (best effort) and returns
     * the same gated payload the dashboard renders.
     */
    public function state(): JsonResponse
    {
        if (! SelfCareSettings::enabled()) {
            return response()->json(['enabled' => false], 403);
        }

        $this->service->refreshLive($this->user());

        return response()->json($this->service->state($this->user()));
    }

    public function ping(): JsonResponse
    {
        return response()->json($this->service->ping($this->user()));
    }

    public function recharge(Request $request)
    {
        $request->validate([
            'gateway' => 'required|string|max:20',
            'amount' => 'required|numeric|min:1',
            'phone' => 'nullable|string|max:20',
        ]);

        $user = $this->user();

        if (! in_array($request->gateway, $this->service->gateways(), true)) {
            return back()->with('error', ucfirst($request->gateway).' payment is not available right now.');
        }

        $invoice = PppoeInvoice::where('pppoe_user_id', $user->id)
            ->where('status', '!=', PppoeInvoice::STATUS_PAID)
            ->orderBy('year')
            ->orderBy('month')
            ->first();

        if (! $invoice) {
            return back()->with('error', 'You have no pending bill to pay.');
        }

        $amount = min(round((float) $request->amount, 2), (float) $invoice->due);

        if ($amount <= 0) {
            return back()->with('error', 'Your bill is already paid.');
        }

        $reference = 'PPA-'.strtoupper(uniqid());
        $result = $this->paymentService->processPayment(
            $request->gateway,
            $amount,
            $reference,
            $request->phone ?: ($user->phone_number ?? '')
        );

        if (empty($result['success'])) {
            return back()->with('error', $result['message'] ?? 'Payment failed to start.');
        }

        Transaction::create([
            'admin_id' => $user->admin_id,
            'type' => 'recharge',
            'method' => $request->gateway,
            'amount' => $amount,
            'fee' => 0,
            'net_amount' => $amount,
            'sender_number' => $request->phone ?: ($user->phone_number ?? null),
            'payment_ref' => $reference,
            'status' => 'pending',
            'notes' => 'PPPoE self-care bill payment for '.$user->username.' (invoice '.$invoice->invoice_no.')',
            'gateway_response' => array_merge($result, [
                'pppoe_user_id' => $user->id,
                'pppoe_invoice_id' => $invoice->id,
            ]),
        ]);

        if (! empty($result['redirect_url'])) {
            return redirect($result['redirect_url']);
        }

        return back()->with('success', 'Payment initiated. Please check your '.ucfirst($request->gateway).' app.');
    }

    public function packageRequest(Request $request)
    {
        $request->validate([
            'profile' => 'required|string|max:100',
            'message' => 'nullable|string|max:500',
        ]);

        $user = $this->user();

        $pending = PppoeSelfCareRequest::where('pppoe_user_id', $user->id)
            ->where('type', PppoeSelfCareRequest::TYPE_PACKAGE_CHANGE)
            ->where('status', PppoeSelfCareRequest::STATUS_PENDING)
            ->exists();

        if ($pending) {
            return back()->with('error', 'You already have a pending package change request.');
        }

        PppoeSelfCareRequest::create([
            'admin_id' => $user->admin_id,
            'pppoe_user_id' => $user->id,
            'type' => PppoeSelfCareRequest::TYPE_PACKAGE_CHANGE,
            'requested_value' => $request->profile,
            'message' => $request->message,
            'status' => PppoeSelfCareRequest::STATUS_PENDING,
        ]);

        return back()->with('success', 'Package change request submitted. Your ISP will review it shortly.');
    }

    public function extendRequest(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|between:1,15',
            'message' => 'nullable|string|max:500',
        ]);

        $user = $this->user();

        $pending = PppoeSelfCareRequest::where('pppoe_user_id', $user->id)
            ->where('type', PppoeSelfCareRequest::TYPE_EXTEND_TIME)
            ->where('status', PppoeSelfCareRequest::STATUS_PENDING)
            ->exists();

        if ($pending) {
            return back()->with('error', 'You already have a pending extend time request.');
        }

        PppoeSelfCareRequest::create([
            'admin_id' => $user->admin_id,
            'pppoe_user_id' => $user->id,
            'type' => PppoeSelfCareRequest::TYPE_EXTEND_TIME,
            'requested_days' => $request->integer('days'),
            'message' => $request->message,
            'status' => PppoeSelfCareRequest::STATUS_PENDING,
        ]);

        return back()->with('success', 'Extend time request submitted. Your ISP will review it shortly.');
    }

    public function ticket(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
        ]);

        $user = $this->user();

        PppoeSupportTicket::create([
            'admin_id' => $user->admin_id,
            'pppoe_user_id' => $user->id,
            'subject' => $request->subject,
            'message' => $request->message,
            'status' => PppoeSupportTicket::STATUS_OPEN,
        ]);

        return back()->with('success', 'Support ticket created. You will see the reply here.');
    }

    private function user(): PppoeUser
    {
        /** @var PppoeUser $user */
        $user = Auth::guard('pppoe')->user();

        return $user;
    }
}
