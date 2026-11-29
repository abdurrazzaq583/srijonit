<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PppoeInvoice;
use App\Models\SelfRegistrationLanding;
use App\Models\Transaction;
use App\Services\HotspotService;
use App\Services\PaymentService;
use App\Services\PppoeBillingService;
use App\Services\SelfRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentCallbackController extends Controller
{
    private PaymentService $paymentService;

    private HotspotService $hotspotService;

    private SelfRegistrationService $selfRegistrationService;

    public function __construct(PaymentService $paymentService, HotspotService $hotspotService, SelfRegistrationService $selfRegistrationService)
    {
        $this->paymentService = $paymentService;
        $this->hotspotService = $hotspotService;
        $this->selfRegistrationService = $selfRegistrationService;
    }

    public function handle(Request $request, string $gateway): Response|View|JsonResponse
    {
        if (! in_array($gateway, ['bkash', 'dgepay', 'eps', 'paystation'])) {
            abort(404);
        }

        $result = $this->paymentService->callback($gateway, $request->all());

        if (empty($result['success'])) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Payment not completed',
            ]);
        }

        $invoice = $result['invoice']
            ?? $result['payment_id']
            ?? $result['raw']['merchantInvoiceNumber']
            ?? $request->input('paymentID')
            ?? $request->input('invoice_number')
            ?? $request->input('unique_txn_id')
            ?? $request->input('MerchantTransactionId')
            ?? null;

        if (! $invoice) {
            return response()->json(['success' => false, 'message' => 'Invoice not found in callback data']);
        }

        $transaction = Transaction::with('sellingPackage')
            ->where('status', 'pending')
            ->where(function ($q) use ($invoice) {
                $q->where('payment_ref', $invoice)
                    ->orWhere('gateway_response->invoice', $invoice)
                    ->orWhere('gateway_response->payment_id', $invoice);
            })
            ->latest()
            ->first();

        if (! $transaction) {
            return response()->json(['success' => false, 'message' => 'No pending transaction found for invoice '.$invoice]);
        }

        $transaction->update([
            'payment_ref' => $invoice,
            'gateway_response' => array_merge($transaction->gateway_response ?? [], $result, ['payment_verified' => true]),
            'notes' => 'Payment verified via '.ucfirst($gateway).' callback',
        ]);

        // Self-care app payments carry the PPPoE invoice to settle: money is
        // taken off the subscriber's bill instead of a hotspot balance.
        $pppoeInvoiceId = $transaction->gateway_response['pppoe_invoice_id'] ?? null;

        if ($pppoeInvoiceId) {
            $transaction->update(['status' => 'completed']);

            $pppoeInvoice = PppoeInvoice::find($pppoeInvoiceId);

            if ($pppoeInvoice) {
                app(PppoeBillingService::class)->pay($pppoeInvoice, (float) $transaction->amount, [
                    'method' => $gateway,
                    'note' => 'Self-care '.$gateway.' payment',
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Payment verified successfully']);
        }

        if ($transaction->type === 'self_registration') {
            try {
                $this->selfRegistrationService->complete($transaction);
            } catch (\Throwable $e) {
                Log::error('Paid hotspot provisioning failed', [
                    'transaction_id' => $transaction->transaction_id,
                    'message' => $e->getMessage(),
                ]);

                $transaction->update([
                    'notes' => 'Payment verified, but hotspot provisioning failed: '.$e->getMessage(),
                ]);

                return response()->view('client.auto-login-error', [
                    'message' => $e->getMessage(),
                    'pageName' => 'Hotspot',
                ], 502);
            }
        } else {
            $transaction->update(['status' => 'completed']);
        }

        if ($transaction->type === 'recharge') {
            $transaction->client?->increment('balance', $transaction->net_amount ?? $transaction->amount);
        } elseif ($transaction->type === 'package_purchase') {
            $this->activatePackage($transaction);
        }

        if ($transaction->type === 'self_registration') {
            $transaction->refresh()->load('client.router', 'sellingPackage');

            $client = $transaction->client;
            $credentials = $transaction->gateway_response['credentials'] ?? [];

            $loginUrl = $client?->router?->login_url ?? '';
            if (! $loginUrl && $client?->router?->gateway) {
                $loginUrl = 'http://'.$client->router->gateway.'/login';
            }

            $username = $credentials['username'] ?? $client?->username ?? '';
            $password = $credentials['password'] ?? '';

            $landing = SelfRegistrationLanding::where('admin_id', $transaction->admin_id)
                ->where('status', true)
                ->first();

            $pageName = $landing?->page_name ?? 'Hotspot';

            return view('client.auto-login', compact('username', 'password', 'loginUrl', 'pageName'));
        }

        return response()->json(['success' => true, 'message' => 'Payment verified successfully']);
    }

    private function activatePackage(Transaction $transaction): void
    {
        $client = $transaction->client;

        if (! $client || ! $transaction->package_id) {
            return;
        }

        $package = Package::find($transaction->package_id);

        if (! $package) {
            return;
        }

        if ($package->isRecurring()) {
            $base = ($client->expire_at && $client->expire_at->isFuture()) ? $client->expire_at : now();
            $expireAt = $package->nextExpiry($base);
        } else {
            $expireAt = now()->addMinutes($package->duration_value ?? 1440);
        }

        $client->update([
            'package_id' => $package->id,
            'expire_at' => $expireAt,
            'status' => 'active',
        ]);

        if ($client->router_id) {
            $this->hotspotService->processHotspotLogin($client->id, $client->router_id);
        }

        $package->increment('total_sold');
        $package->increment('total_revenue', $package->price);

        $billing = app(\App\Services\HotspotBillingService::class);
        if ($billing->isRecurring($client->fresh())) {
            $billing->markPaidForClient($client, (float) ($transaction->net_amount ?? $transaction->amount), [
                'note' => 'Gateway payment '.$transaction->transaction_id,
            ]);
        }
    }
}
