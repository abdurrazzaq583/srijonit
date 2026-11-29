<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\HotspotService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PortalController extends Controller
{
    private HotspotService $hotspotService;

    private PaymentService $paymentService;

    public function __construct(HotspotService $hotspotService, PaymentService $paymentService)
    {
        $this->hotspotService = $hotspotService;
        $this->paymentService = $paymentService;
    }

    public function showLogin()
    {
        if (Auth::guard('client')->check()) {
            return redirect()->route('client.dashboard');
        }

        return view('client.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $client = Client::where('username', $request->username)->first();

        if (! $client || ! Hash::check($request->password, $client->password)) {
            return back()->withErrors(['username' => 'Invalid credentials'])->onlyInput('username');
        }

        Auth::guard('client')->login($client);
        $request->session()->regenerate();

        return redirect()->intended(route('client.dashboard'));
    }

    public function showRegister()
    {
        $packages = Package::where('status', true)->get();

        return view('client.register', compact('packages'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|unique:clients,username',
            'password' => 'required|string|min:6|confirmed',
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
        ]);

        $client = Client::create([
            'username' => $request->username,
            'password' => $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'registered_by' => 'self',
            'status' => 'inactive',
            'registration_ip' => $request->ip(),
        ]);

        Auth::guard('client')->login($client);
        $request->session()->regenerate();

        return redirect()->route('client.dashboard')
            ->with('success', 'Registration successful! Please purchase a package to activate your account.');
    }

    public function dashboard()
    {
        $client = Auth::guard('client')->user();
        $client->load(['package', 'router', 'transactions' => function ($q) {
            $q->latest()->limit(10);
        }]);

        $packages = Package::where('status', true)->get();

        return view('client.dashboard', compact('client', 'packages'));
    }

    public function recharge(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:bkash,rocket,nagad,dgepay,eps,paystation',
            'phone' => 'required|string',
        ]);

        $client = Auth::guard('client')->user();
        $invoice = 'INV-'.strtoupper(uniqid());

        $result = $this->paymentService->processPayment(
            $request->method,
            $request->amount,
            $invoice,
            $request->phone
        );

        if ($result['success']) {
            Transaction::create([
                'client_id' => $client->id,
                'type' => 'recharge',
                'method' => $request->method,
                'amount' => $request->amount,
                'fee' => 0,
                'net_amount' => $request->amount,
                'sender_number' => $request->phone,
                'payment_ref' => $invoice,
                'status' => 'pending',
                'gateway_response' => $result,
            ]);

            if (! empty($result['redirect_url'])) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Payment initiated',
                        'redirect_url' => $result['redirect_url'],
                    ]);
                }

                return redirect($result['redirect_url']);
            }

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Payment initiated. Please check your '.ucfirst($request->method).' app.']);
            }

            return back()->with('success', 'Payment initiated. Please check your '.ucfirst($request->method).' app.');
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Payment failed'], 422);
        }

        return back()->with('error', $result['message'] ?? 'Payment failed');
    }

    public function purchasePackage(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'method' => 'required|in:bkash,rocket,nagad,dgepay,eps,paystation,balance',
        ]);

        $client = Auth::guard('client')->user();
        $package = Package::findOrFail($request->package_id);

        if ($request->method === 'balance') {
            if ($client->balance < $package->price) {
                return back()->with('error', 'Insufficient balance');
            }

            $client->decrement('balance', $package->price);

            $expireAt = now()->addMinutes($package->duration_value ?? 1440);

            $client->update([
                'package_id' => $package->id,
                'expire_at' => $expireAt,
                'status' => 'active',
            ]);

            if ($client->router_id) {
                $this->hotspotService->processHotspotLogin($client->id, $client->router_id);
            }

            Transaction::create([
                'client_id' => $client->id,
                'type' => 'package_purchase',
                'method' => 'manual',
                'amount' => $package->price,
                'fee' => 0,
                'net_amount' => $package->price,
                'package_id' => $package->id,
                'status' => 'completed',
                'processed_by' => null,
            ]);

            $package->increment('total_sold');
            $package->increment('total_revenue', $package->price);

            return redirect()->route('client.dashboard')
                ->with('success', 'Package purchased successfully!');
        }

        $invoice = 'INV-'.strtoupper(uniqid());
        $result = $this->paymentService->processPayment(
            $request->method,
            $package->price,
            $invoice,
            $client->phone ?? ''
        );

        if ($result['success']) {
            Transaction::create([
                'client_id' => $client->id,
                'type' => 'package_purchase',
                'method' => $request->method,
                'amount' => $package->price,
                'fee' => 0,
                'net_amount' => $package->price,
                'package_id' => $package->id,
                'sender_number' => $client->phone,
                'payment_ref' => $invoice,
                'status' => 'pending',
                'gateway_response' => $result,
            ]);

            if (! empty($result['redirect_url'])) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Payment initiated',
                        'redirect_url' => $result['redirect_url'],
                    ]);
                }

                return redirect($result['redirect_url']);
            }

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Payment initiated']);
            }

            return back()->with('success', 'Payment initiated');
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Payment failed'], 422);
        }

        return back()->with('error', $result['message'] ?? 'Payment failed');
    }

    public function logout(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('client.login');
    }
}
