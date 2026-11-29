<?php

namespace App\Http\Controllers;

use App\Models\SaBalance;
use App\Models\SaInvoice;
use App\Models\SuperSetting;
use App\Services\PaymentService;
use App\Services\SaasService;
use Illuminate\Http\Request;

class SaPaymentCallbackController extends Controller
{
    public function handle(Request $request, string $gateway)
    {
        if (! in_array($gateway, ['dgepay', 'eps', 'paystation'])) {
            abort(404);
        }

        $ps = new PaymentService(static fn ($key, $default = null) => SuperSetting::get('sa_'.$key, $default));
        $result = $ps->callback($gateway, $request->all());

        if (empty($result['success'])) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Payment not completed',
            ]);
        }

        $ref = $result['invoice']
            ?? $result['payment_id']
            ?? $request->input('invoice_number')
            ?? $request->input('unique_txn_id')
            ?? $request->input('MerchantTransactionId')
            ?? null;

        if (! $ref) {
            return response()->json(['success' => false, 'message' => 'Reference not found in callback data']);
        }

        // 1) Monthly invoice payment
        $invoice = SaInvoice::where('invoice_no', $ref)->where('status', 'pending')->first();

        if ($invoice) {
            app(SaasService::class)->settleInvoice($invoice, $gateway, $result);

            return response()->json(['success' => true, 'message' => "Invoice {$ref} paid successfully"]);
        }

        // 2) Advance balance recharge
        $balance = SaBalance::where('reference', $ref)->where('status', 'pending')->first();

        if ($balance) {
            $admin = $balance->admin;

            if ($admin) {
                $newBalance = (float) $admin->advance_balance + (float) $balance->amount;

                $admin->update(['advance_balance' => $newBalance]);
                $balance->update([
                    'status' => 'completed',
                    'balance_after' => $newBalance,
                    'gateway_response' => $result,
                ]);

                app(SaasService::class)->autoSettle($admin);
            }

            return response()->json(['success' => true, 'message' => 'Recharge credited successfully']);
        }

        return response()->json(['success' => false, 'message' => 'No matching invoice or recharge found']);
    }
}
