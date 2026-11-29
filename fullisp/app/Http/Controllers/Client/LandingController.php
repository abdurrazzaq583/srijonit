<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Router;
use App\Models\SelfRegistrationLanding;
use App\Models\SellingPackage;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Services\HotspotService;
use App\Services\PaymentService;
use App\Services\SelfRegistrationService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LandingController extends Controller
{
    private PaymentService $paymentService;

    private SmsService $smsService;

    private SelfRegistrationService $selfRegistrationService;

    private HotspotService $hotspotService;

    public function __construct(
        PaymentService $paymentService,
        SmsService $smsService,
        SelfRegistrationService $selfRegistrationService,
        HotspotService $hotspotService
    ) {
        $this->paymentService = $paymentService;
        $this->smsService = $smsService;
        $this->selfRegistrationService = $selfRegistrationService;
        $this->hotspotService = $hotspotService;
    }

    public function show(Request $request, string $slug)
    {
        $landing = $this->landing($slug);

        if ($request->filled('link-login-only') || $request->filled('hostname') || $request->filled('server')) {
            session([
                'landing_hotspot_link' => $request->query('link-login-only', $request->query('link_login_only', '')),
                'landing_hotspot_server' => $request->query('hostname', $request->query('server', '')),
                'landing_hotspot_mac' => $request->query('mac', ''),
                'landing_hotspot_ip' => $request->query('ip', ''),
                'landing_hotspot_dst' => $request->query('dst', $request->query('link-orig', 'https://www.google.com')),
            ]);
        }

        if ($request->has('package')) {
            $pkg = SellingPackage::where('id', $request->integer('package'))
                ->where('admin_id', $landing->admin_id)
                ->where('status', true)
                ->first();

            if ($pkg) {
                session([
                    'landing_package_id' => $pkg->id,
                    'package_buy' => true,
                ]);
            }
        }

        $packages = $landing->sellingPackages()
            ->with('basePackage')
            ->orderBy('price')
            ->get();

        $preselected = null;
        $preselectedId = (int) session('landing_package_id');

        if ($preselectedId) {
            $preselected = $packages->firstWhere('id', $preselectedId);
            if ($preselected) {
                $packages = collect([$preselected]);
            }
        }

        $phone = session('landing_phone');
        $verifiedPhone = session('landing_verified_phone');

        $step = 'phone';
        if ($phone) {
            $step = $landing->require_otp && $verifiedPhone !== $phone ? 'otp' : 'packages';
        }

        $state = session('landing_state', 'search');
        $clientData = session('landing_client_data');
        $searchQuery = session('landing_search_query');
        $conflictClient = session('landing_conflict_client');

        return view('client.landing.show', compact(
            'landing', 'packages', 'phone', 'verifiedPhone', 'step', 'preselected',
            'state', 'clientData', 'searchQuery', 'conflictClient'
        ))->with('gateways', $this->availableGateways())
            ->with('demoMode', $this->demoMode());
    }

    public function submitPhone(Request $request, string $slug)
    {
        $landing = $this->landing($slug);

        $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ]);

        $phone = $request->phone;
        session(['landing_phone' => $phone]);

        if ($landing->require_otp) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $this->smsService->send($phone, 'Your '.$landing->page_name.' OTP is '.$code);

            session([
                'landing_otp_code' => $code,
                'landing_otp_expires' => now()->addMinutes(10)->timestamp,
            ]);

            if ($this->demoMode()) {
                session(['landing_demo_otp' => $code]);

                return redirect()->route('landing.show', $slug)
                    ->with('success', 'Demo mode: SMS is not configured, so the OTP is shown below.');
            }

            return redirect()->route('landing.show', $slug)
                ->with('success', 'OTP sent to '.$phone);
        }

        session(['landing_verified_phone' => $phone]);

        return redirect()->route('landing.show', $slug);
    }

    public function submitOtp(Request $request, string $slug)
    {
        $this->landing($slug);

        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $code = session('landing_otp_code');
        $expires = session('landing_otp_expires');
        $phone = session('landing_phone');

        if (! $code || ! $expires || now()->timestamp > (int) $expires) {
            return back()->with('error', 'OTP expired. Please request a new code.');
        }

        if (! hash_equals((string) $code, (string) $request->code)) {
            return back()->with('error', 'Invalid OTP code. Please try again.');
        }

        session(['landing_verified_phone' => $phone]);
        session()->forget(['landing_otp_code', 'landing_otp_expires', 'landing_demo_otp']);

        return redirect()->route('landing.show', $slug)->with('success', 'Phone verified successfully.');
    }

    // 1. Unified Search Handler (Mobile, Username, Voucher)
    public function unifiedSearch(Request $request, string $slug)
    {
        $landing = $this->landing($slug);

        $request->validate([
            'query' => 'required|string|min:3|max:50',
        ]);

        $query = trim((string) $request->input('query'));
        session(['landing_search_query' => $query]);

        // Check if query is Voucher
        $voucher = Voucher::where('voucher_code', $query)
            ->orWhere('scratch_code', $query)
            ->with(['sellingPackage.router', 'package'])
            ->first();

        if ($voucher) {
            if ($voucher->status !== 'available') {
                return back()->with('error', 'This voucher has already been used or expired.');
            }

            return $this->handleVoucherLoginFlow($landing, $voucher);
        }

        // Check if query is Client username or Phone
        $client = Client::where('admin_id', $landing->admin_id)
            ->where(function ($q) use ($query) {
                $q->where('username', $query)
                    ->orWhere('phone', $query);
            })
            ->with('router')
            ->first();

        if ($client) {
            $activeSession = HotspotActive::where('client_id', $client->id)->first();

            if ($activeSession) {
                session([
                    'landing_state' => 'active_conflict',
                    'landing_conflict_client' => $client,
                ]);

                return redirect()->route('landing.show', $slug)
                    ->with('error', 'This account is currently active on another device/zone.');
            }

            // Voucher user (active & not expired) → auto-login without password
            if ($client->registered_by === 'voucher' && $client->status === 'active' && ! $client->isExpired()) {
                return $this->autoLoginVoucherClient($landing, $client);
            }

            session([
                'landing_state' => 'user_found',
                'landing_client_data' => $client,
            ]);

            return redirect()->route('landing.show', $slug);
        }

        // If not found and looks like a phone number → treat as a new user and
        // send them to the package buy step.
        if (preg_match('/^01[3-9][0-9]{8}$/', $query)) {
            session([
                'landing_phone' => $query,
                'landing_verified_phone' => $query,
                'package_buy' => true,
            ]);

            return redirect()->route('landing.show', $slug);
        }

        return back()->with('error', 'No user, phone or voucher found matching "'.$query.'".');
    }

    // 2. Handle Login with Password/PIN
    public function loginSubmit(Request $request, string $slug)
    {
        $landing = $this->landing($slug);
        $client = session('landing_client_data');

        if (! $client) {
            return redirect()->route('landing.show', $slug)->with('error', 'Session expired. Please search again.');
        }

        $request->validate([
            'password' => 'required|string',
        ]);

        $clientId = $client->id ?? $request->integer('client_id');
        $realClient = Client::find($clientId);

        if (! $realClient) {
            return redirect()->route('landing.show', $slug)->with('error', 'User not found.');
        }

        $valid = false;
        if ($realClient->pin && Hash::check($request->password, $realClient->pin)) {
            $valid = true;
        } elseif ($realClient->password === $request->password || $realClient->phone === $request->password) {
            $valid = true;
        }

        if (! $valid) {
            return back()->with('error', 'Incorrect password or PIN.');
        }

        $hotspotLink = $request->input('link_login', $request->query('link-login-only', session('landing_hotspot_link', '')));
        $server = $request->input('server', $request->query('server', $request->query('hostname', session('landing_hotspot_server', ''))));
        $mac = $request->input('mac', $request->query('mac', session('landing_hotspot_mac', '')));
        $ip = $request->input('ip', $request->query('ip', session('landing_hotspot_ip', '')));
        $dst = $request->input('dst', $request->query('dst', $request->query('link-orig', session('landing_hotspot_dst', 'https://www.google.com'))));

        $result = $this->hotspotService->handlePhonePinLogin(
            $realClient->phone ?: $realClient->username,
            $request->password,
            null,
            $server,
            $mac,
            $ip
        );

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        $this->clearSession();

        if (! empty($result['loginUrl']) || $hotspotLink) {
            return view('client.auto-login', [
                'username' => $result['username'] ?? $realClient->username,
                'password' => $result['password'] ?? $request->password,
                'loginUrl' => $hotspotLink ?: $result['loginUrl'],
                'dst' => $dst,
                'pageName' => 'Hotspot',
            ]);
        }

        return redirect()->route('landing.show', $slug)
            ->with('success', 'Logged in successfully! Connecting you to internet...');
    }

    // 3. Kick from other device & Login
    public function kickAndLogin(Request $request, string $slug)
    {
        $conflict = session('landing_conflict_client');
        if (! $conflict) {
            return redirect()->route('landing.show', $slug);
        }

        $this->hotspotService->kickExistingSession($conflict);
        HotspotActive::where('client_id', $conflict->id)->delete();

        session([
            'landing_state' => 'user_found',
            'landing_client_data' => $conflict,
        ]);
        session()->forget('landing_conflict_client');

        return redirect()->route('landing.show', $slug)
            ->with('success', 'Previous session terminated. You can now login here.');
    }

    // 4. Send OTP for Forgot Password / Set Password
    public function sendOtpForPassword(Request $request, string $slug)
    {
        $landing = $this->landing($slug);
        $client = session('landing_client_data') ?? session('landing_conflict_client');
        $phone = $client->phone ?? session('landing_phone');

        if (! $phone) {
            return back()->with('error', 'Phone number not found.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->smsService->send($phone, 'Your WiFi Security OTP is '.$code);

        session([
            'landing_otp_code' => $code,
            'landing_otp_expires' => now()->addMinutes(10)->timestamp,
            'landing_otp_phone' => $phone,
            'landing_state' => 'otp_verify',
        ]);

        if ($this->demoMode()) {
            session(['landing_demo_otp' => $code]);

            return back()->with('success', 'Demo mode OTP: '.$code);
        }

        return back()->with('success', 'OTP sent to '.$phone);
    }

    // 5. Verify OTP and Set New Password / Auto Login
    public function verifyOtpAndSetPassword(Request $request, string $slug)
    {
        $landing = $this->landing($slug);
        $request->validate([
            'code' => 'required|digits:6',
            'new_password' => 'required|string|min:4|max:20',
        ]);

        $code = session('landing_otp_code');
        $expires = session('landing_otp_expires');
        $phone = session('landing_otp_phone');

        if (! $code || ! $expires || now()->timestamp > (int) $expires) {
            return back()->with('error', 'OTP expired. Please request a new code.');
        }

        if (! hash_equals((string) $code, (string) $request->code)) {
            return back()->with('error', 'Invalid OTP code.');
        }

        $client = Client::where('phone', $phone)->where('admin_id', $landing->admin_id)->first();
        if (! $client) {
            return redirect()->route('landing.show', $slug)->with('error', 'Client not found for this phone.');
        }

        $client->update([
            'pin' => Hash::make($request->new_password),
            'password' => $request->new_password,
            'pin_set_at' => now(),
        ]);

        $this->hotspotService->kickExistingSession($client);
        HotspotActive::where('client_id', $client->id)->delete();

        session()->forget(['landing_otp_code', 'landing_otp_expires', 'landing_demo_otp', 'landing_otp_phone']);

        $result = $this->hotspotService->handlePhonePinLogin(
            $phone,
            $request->new_password,
            $client->router_id ? (int) $client->router_id : null,
            null,
            null,
            request()->ip()
        );

        $this->clearSession();

        if ($result['success']) {
            if (! empty($result['loginUrl'])) {
                return view('client.auto-login', [
                    'username' => $result['username'] ?? $client->username,
                    'password' => $result['password'] ?? $request->new_password,
                    'loginUrl' => $result['loginUrl'],
                    'dst' => request()->query('dst', 'https://www.google.com'),
                    'pageName' => 'Hotspot',
                ]);
            }

            return redirect()->route('landing.show', $slug)
                ->with('success', 'Password set & logged in successfully!');
        }

        return redirect()->route('landing.show', $slug)->with('success', 'Password updated successfully! Please login with your new password.');
    }

    public function purchase(Request $request, string $slug)
    {
        $landing = $this->landing($slug);
        $phone = session('landing_phone') ?? session('landing_verified_phone') ?? $request->phone;

        if (! $phone) {
            return redirect()->route('landing.show', $slug)->with('error', 'Please verify your phone number first.');
        }

        $available = $this->availableGateways();

        $request->validate([
            'selling_package_id' => 'required|integer',
            'method' => 'required|string|in:'.implode(',', $available),
        ]);

        $package = SellingPackage::with('basePackage')
            ->where('admin_id', $landing->admin_id)
            ->where('status', true)
            ->findOrFail($request->selling_package_id);

        $invoice = 'LND-'.strtoupper(Str::random(10));

        if ($this->demoMode() && ! $this->paymentService->isConfigured($request->method)) {
            $result = [
                'success' => true,
                'message' => 'Payment initiated (demo mode)',
                'demo' => true,
            ];
        } else {
            $result = $this->paymentService->processPayment($request->method, (float) $package->price, $invoice, $phone);
        }

        if (empty($result['success'])) {
            return back()->with('error', $result['message'] ?? 'Payment failed');
        }

        Transaction::create([
            'admin_id' => $landing->admin_id,
            'type' => 'self_registration',
            'method' => $request->method,
            'amount' => $package->price,
            'fee' => 0,
            'net_amount' => $package->price,
            'selling_package_id' => $package->id,
            'payment_ref' => $invoice,
            'sender_number' => $phone,
            'status' => 'pending',
            'notes' => 'Self registration via /r/'.$landing->slug,
            'gateway_response' => $result,
        ]);

        if (! empty($result['redirect_url'])) {
            return redirect($result['redirect_url']);
        }

        return redirect()->route('landing.status', [$slug, $invoice])
            ->with('success', 'Payment initiated. Complete the payment in your '.ucfirst($request->method).' app.');
    }

    public function status(string $slug, string $invoice)
    {
        $landing = $this->landing($slug);

        $transaction = Transaction::with(['client.router', 'sellingPackage'])
            ->where('type', 'self_registration')
            ->where('payment_ref', $invoice)
            ->latest()
            ->first();

        abort_unless($transaction, 404);

        $provisioningError = null;
        if ($transaction->status === 'pending' && ! empty($transaction->gateway_response['payment_verified'])) {
            try {
                $this->selfRegistrationService->complete($transaction);
                $transaction->refresh()->load(['client.router', 'sellingPackage']);
            } catch (\Throwable $e) {
                $provisioningError = $e->getMessage();
            }
        }

        $client = $transaction->client;
        $credentials = $transaction->gateway_response['credentials'] ?? [];

        return view('client.landing.status', compact('landing', 'transaction', 'client', 'credentials', 'provisioningError'))
            ->with('demoMode', $this->demoMode());
    }

    public function demoConfirm(string $slug, string $invoice)
    {
        $landing = $this->landing($slug);

        if (! $this->demoMode()) {
            abort(403, 'Payment simulation is only available in demo mode.');
        }

        $transaction = Transaction::with('sellingPackage')
            ->where('type', 'self_registration')
            ->where('payment_ref', $invoice)
            ->latest()
            ->first();

        abort_unless($transaction, 404);

        if ($transaction->status === 'completed') {
            return redirect()->route('landing.status', [$slug, $invoice])
                ->with('success', 'Payment already confirmed.');
        }

        $this->selfRegistrationService->complete($transaction);

        return redirect()->route('landing.status', [$slug, $invoice])
            ->with('success', 'Payment confirmed. Your WiFi account is ready!');
    }

    public function reset(string $slug)
    {
        $this->clearSession();

        return redirect()->route('landing.show', $slug);
    }

    private function clearSession(): void
    {
        session()->forget([
            'landing_phone', 'landing_verified_phone', 'landing_otp_code',
            'landing_otp_expires', 'landing_demo_otp', 'landing_package_id',
            'landing_state', 'landing_client_data', 'landing_search_query',
            'landing_conflict_client', 'landing_otp_phone', 'package_buy',
            'landing_hotspot_link', 'landing_hotspot_server', 'landing_hotspot_mac',
            'landing_hotspot_ip', 'landing_hotspot_dst',
        ]);
    }

    private function handleVoucherLoginFlow(SelfRegistrationLanding $landing, Voucher $voucher)
    {
        $sellingPackage = $voucher->sellingPackage;
        if (! $sellingPackage) {
            return back()->with('error', 'Voucher selling package not configured.');
        }

        $duration = $sellingPackage->duration_value ?? 1440;
        $password = 'vouch'.rand(1000, 9999);

        $client = Client::create([
            'admin_id' => $landing->admin_id,
            'username' => 'v-'.$voucher->voucher_code,
            'password' => $password,
            'full_name' => 'Voucher User',
            'registered_by' => 'voucher',
            'status' => 'active',
            'selling_package_id' => $sellingPackage->id,
            'router_id' => $sellingPackage->router_id,
            'hotspot_server' => $sellingPackage->router?->hotspot_server ?? '',
            'speed_profile' => $sellingPackage->basePackage?->user_profile ?? 'default',
            'expire_at' => now()->addMinutes($duration),
            'is_active' => true,
            'voucher_id' => $voucher->id,
        ]);

        $voucher->update(['status' => 'used', 'used_at' => now()]);

        $result = ['success' => false];
        if ($client->router_id) {
            $router = Router::find($client->router_id);
            if ($router && $router->status === 'online') {
                $result = $this->hotspotService->processHotspotLogin($client->id, $router->id, $password);
            }
        }

        $this->clearSession();

        if (! empty($result['success']) && ! empty($result['loginUrl'])) {
            return view('client.auto-login', [
                'username' => $client->username,
                'password' => $password,
                'loginUrl' => $result['loginUrl'],
                'dst' => request()->query('dst', 'https://www.google.com'),
                'pageName' => 'Hotspot',
            ]);
        }

        return redirect()->route('landing.show', $landing->slug)
            ->with('success', 'Voucher activated! Username: '.$client->username.' Password: '.$password);
    }

    private function autoLoginVoucherClient(SelfRegistrationLanding $landing, Client $client)
    {
        $slug = $landing->slug;
        $password = 'vouch'.rand(1000, 9999);
        $router = $client->router ?: ($client->router_id ? Router::find($client->router_id) : null);

        if ($router && $router->status === 'online') {
            $client->update(['password' => $password, 'last_login' => now()]);
            $result = $this->hotspotService->processHotspotLogin($client->id, $router->id, $password);

            $this->clearSession();

            if (! empty($result['success']) && ! empty($result['loginUrl'])) {
                return view('client.auto-login', [
                    'username' => $client->username,
                    'password' => $password,
                    'loginUrl' => $result['loginUrl'],
                    'dst' => request()->query('dst', 'https://www.google.com'),
                    'pageName' => 'Hotspot',
                ]);
            }
        }

        $this->clearSession();
        session([
            'landing_state' => 'user_found',
            'landing_client_data' => $client,
        ]);

        return redirect()->route('landing.show', $slug)
            ->with('error', 'Voucher account is active. Router is offline — please contact support to connect.');
    }

    private function landing(string $slug): SelfRegistrationLanding
    {
        $landing = SelfRegistrationLanding::where('slug', $slug)->where('status', true)->first();
        abort_unless($landing, 404);

        return $landing;
    }

    private function availableGateways(): array
    {
        $available = collect(['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation'])
            ->filter(fn (string $g) => $this->paymentService->isEnabled($g))
            ->filter(fn (string $g) => $this->paymentService->isConfigured($g) || $this->demoMode())
            ->values()
            ->all();

        if ($this->demoMode() || empty($available)) {
            array_unshift($available, 'demo');
        }

        return array_values(array_unique($available));
    }

    private function demoMode(): bool
    {
        return ! $this->smsService->configured() || app()->environment('local', 'testing');
    }
}
