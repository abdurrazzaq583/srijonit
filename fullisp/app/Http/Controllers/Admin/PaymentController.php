<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\HotspotBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['client', 'package']);

        if ($method = $request->input('method')) {
            $query->where('method', $method);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('username', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%");
                    });
            });
        }

        $transactions = $query->latest()->paginate(20)->withQueryString();
        $totalRevenue = Transaction::where('status', 'completed')->sum('net_amount');

        $paymentMethods = ['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation', 'sslcommerz', 'aamarpay', 'shurjopay', 'portwallet', 'moneybag', 'manual'];
        $methodTotals = [];
        foreach ($paymentMethods as $pm) {
            $methodTotals[$pm] = Transaction::where('status', 'completed')->where('method', $pm)->sum('net_amount');
        }

        return view('admin.payments.index', compact('transactions', 'totalRevenue', 'methodTotals'));
    }

    public function rechargeForm(Request $request)
    {
        $clients = Client::orderBy('username')->get();
        $packages = Package::where('status', true)->get();
        $selectedClient = $request->input('client_id') ? Client::find($request->input('client_id')) : null;

        return view('admin.payments.recharge', compact('clients', 'packages', 'selectedClient'));
    }

    public function recharge(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:manual,cash,bkash,rocket,nagad,dgepay,eps,paystation,sslcommerz,aamarpay,shurjopay,portwallet,moneybag,card',
            'package_id' => 'nullable|exists:packages,id',
            'sender_number' => 'nullable|string',
            'notes' => 'nullable|string',
            'from_client' => 'nullable|boolean',
        ]);

        $client = Client::findOrFail($request->client_id);

        DB::beginTransaction();

        try {
            $transaction = Transaction::create([
                'client_id' => $client->id,
                'type' => $request->package_id ? 'package_purchase' : 'recharge',
                'method' => $request->method,
                'amount' => $request->amount,
                'fee' => 0,
                'net_amount' => $request->amount,
                'package_id' => $request->package_id,
                'sender_number' => $request->sender_number,
                'status' => 'completed',
                'notes' => $request->notes,
                'processed_by' => auth('admin')->id(),
            ]);

            $client->increment('balance', $request->amount);

            if ($request->package_id) {
                $package = Package::find($request->package_id);
                if ($package) {
                    if ($package->isRecurring()) {
                        $base = ($client->expire_at && \Carbon\Carbon::parse($client->expire_at)->isFuture())
                            ? $client->expire_at
                            : now();
                        $expireAt = $package->nextExpiry($base);
                    } else {
                        $expireAt = now()->addMinutes($package->duration_value ?? 1440);
                    }

                    $client->update([
                        'package_id' => $package->id,
                        'expire_at' => $expireAt,
                        'status' => 'active',
                    ]);

                    $package->increment('total_sold');
                    $package->increment('total_revenue', $request->amount);

                    $transaction->update(['type' => 'package_purchase']);
                }
            }

            $billing = app(HotspotBillingService::class);
            if ($billing->isRecurring($client->fresh())) {
                $billing->markPaidForClient($client, (float) $request->amount, [
                    'note' => 'Recharge '.$transaction->transaction_id,
                ]);
            }

            DB::commit();

            if ($request->boolean('from_client')) {
                return redirect()->route('admin.clients.show', $client->id)
                    ->with('success', 'Recharge completed successfully. Transaction: '.$transaction->transaction_id);
            }

            return redirect()->route('admin.payments.index')
                ->with('success', 'Recharge completed successfully. Transaction: '.$transaction->transaction_id);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Recharge failed: '.$e->getMessage());
        }
    }
}
