<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\SelfRegistrationLanding;
use App\Models\SellingPackage;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\HotspotApiService;
use App\Services\PaymentService;
use App\Services\PortalTokenService;
use App\Services\SelfRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * JSON backend for the Net Doctor mobile app's customer journeys:
 * register, OTP, PIN, package, real-gateway payment, voucher, hotspot login
 * and hotspot self-care.
 *
 * The web landing page (Blade + session) already owns these flows for browsers.
 * This controller reuses the same services but speaks JSON and uses signed
 * per-customer tokens instead of a session, so the phone never has to keep
 * cookies or scrape CSRF tokens.
 *
 * Deliberate policy (operator's choice):
 *   - OTP is DEMO only: no SMS gateway is called, the code is returned to the
 *     app so it can be shown during testing. Change portal_demo_otp in Settings.
 *   - Payment is REAL gateways only: `demo` is never offered or accepted here.
 *     A gateway must be both enabled and fully configured in the admin panel.
 */
class HotspotPortalController extends Controller
{
    private const OTP_TTL = 600;      // 10 minutes
    private const VERIFY_TTL = 1800;  // 30 minutes after OTP verify

    // ---------------------------------------------------------------- public

    /** Everything the app needs before a user starts any flow. */
    public function bootstrap(PaymentService $pay): JsonResponse
    {
        $adminId = $this->adminId();

        return $this->ok([
            'brand' => [
                'name' => Setting::get('company_name', Setting::get('site_name', config('app.name'))),
                'support_phone' => Setting::get('support_phone', Setting::get('hotspot_support_phone', '')),
            ],
            'otp' => [
                'mode' => 'demo',
                'demo_code' => $this->demoOtp(),
            ],
            'payment' => [
                'mode' => 'real',
                'gateways' => $this->realGateways($pay),
            ],
            'packages' => $this->packageList($adminId),
        ]);
    }

    /**
     * Demo OTP: generate a code, keep it in the cache for this phone and hand
     * it straight back. No SMS is sent.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $phone = $this->cleanPhone($request->input('phone'));
        if (! $this->validPhone($phone)) {
            return $this->fail('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন। যেমন: 01712345678');
        }

        $code = $this->demoOtp();
        Cache::put($this->otpKey($phone), $code, now()->addSeconds(self::OTP_TTL));
        Cache::forget($this->verifiedKey($phone));

        return $this->ok([
            'mode' => 'demo',
            'demo_otp' => $code,
            'expires_in' => self::OTP_TTL,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $phone = $this->cleanPhone($request->input('phone'));
        $code = trim((string) $request->input('code', ''));
        if (! $this->validPhone($phone)) {
            return $this->fail('মোবাইল নম্বর ঠিক নেই।');
        }

        $expected = (string) Cache::get($this->otpKey($phone), '');
        if ($expected === '' || ! hash_equals($expected, $code)) {
            return $this->fail('OTP মেলেনি। আবার দেখে লিখুন, অথবা “আবার পাঠান” চাপুন।');
        }

        Cache::put($this->verifiedKey($phone), true, now()->addSeconds(self::VERIFY_TTL));
        Cache::forget($this->otpKey($phone));

        return $this->ok(['verified' => true]);
    }

    /**
     * New account: OTP-verified phone + PIN + package + real payment.
     * Provisioning happens later, from payment-status, once the gateway
     * callback has marked the transaction verified — exactly like /r/{slug}.
     */
    public function register(
        Request $request,
        PaymentService $pay,
        SelfRegistrationService $selfReg
    ): JsonResponse {
        $phone = $this->cleanPhone($request->input('phone'));
        $pin = trim((string) $request->input('pin', ''));
        $method = (string) $request->input('method', '');
        $packageId = (int) $request->input('selling_package_id', 0);

        if (! $this->validPhone($phone) || ! $this->isVerified($phone)) {
            return $this->fail('প্রথমে মোবাইল নম্বর OTP দিয়ে যাচাই করুন।', 'verify_phone');
        }
        if (! preg_match('/^\d{4}$/', $pin)) {
            return $this->fail('৪ ডিজিটের একটি PIN দিন।');
        }

        $allowed = array_column($this->realGateways($pay), 'id');
        if (! in_array($method, $allowed, true)) {
            return $this->fail('কোনো real payment gateway সেট করা নেই। অ্যাডমিনে gateway চালু করে দিন।', 'no_gateway');
        }

        $package = SellingPackage::with('basePackage')
            ->where('admin_id', $this->adminId())
            ->where('status', true)
            ->find($packageId);
        if (! $package) {
            return $this->fail('প্যাকেজ পাওয়া যায়নি।');
        }

        $invoice = 'LND-'.strtoupper(Str::random(10));
        $result = $pay->processPayment($method, (float) $package->price, $invoice, $phone);
        if (empty($result['success'])) {
            return $this->fail($result['message'] ?? 'Payment শুরু করা যায়নি।');
        }

        Transaction::create([
            'admin_id' => $package->admin_id,
            'type' => 'self_registration',
            'method' => $method,
            'amount' => $package->price,
            'fee' => 0,
            'net_amount' => $package->price,
            'selling_package_id' => $package->id,
            'payment_ref' => $invoice,
            'sender_number' => $phone,
            'status' => 'pending',
            'notes' => 'Self registration via Net Doctor app',
            'gateway_response' => array_merge($result, [
                'pin_hash' => Hash::make($pin),
            ]),
        ]);

        $this->consumeVerified($phone);

        return $this->ok([
            'invoice' => $invoice,
            'package' => $package->name,
            'amount' => (float) $package->price,
            'payment' => $result,
            'redirect_url' => $result['redirect_url'] ?? ($result['webview_url'] ?? ($result['payment_url'] ?? '')),
            'poll_url' => 'portal/payment-status?invoice='.$invoice,
        ]);
    }

    /**
     * Voucher typed into the app. Reuses the exact same redemption service as
     * the hotspot auth API, then stores the chosen PIN for self-care.
     */
    public function voucher(
        Request $request,
        HotspotApiService $api,
        PortalTokenService $tokens
    ): JsonResponse {
        $phone = $this->cleanPhone($request->input('phone'));
        $pin = trim((string) $request->input('pin', ''));
        $voucher = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $request->input('voucher', '')));

        if (! $this->validPhone($phone) || ! $this->isVerified($phone)) {
            return $this->fail('প্রথমে মোবাইল নম্বর OTP দিয়ে যাচাই করুন।', 'verify_phone');
        }
        if (! preg_match('/^\d{4}$/', $pin)) {
            return $this->fail('৪ ডিজিটের একটি PIN দিন।');
        }
        if (strlen($voucher) < 6) {
            return $this->fail('সঠিক voucher number দিন।');
        }

        $auth = $api->authenticate([
            'username' => $voucher,
            'password' => '',
            'mac' => (string) $request->input('mac', ''),
            'ip' => (string) $request->input('ip', ''),
        ]);

        if (! $auth['accept']) {
            return $this->fail($auth['message'] ?: 'Voucher valid নয় বা ইতিমধ্যে ব্যবহার হয়েছে।');
        }

        $client = $auth['client'];
        $client->update([
            'phone' => $phone,
            'pin' => Hash::make($pin),
            'pin_set_at' => now(),
        ]);
        $this->consumeVerified($phone);

        return $this->ok([
            'username' => $auth['username'],
            'password' => $auth['password'],
            'portal_token' => $tokens->issue($client),
            'account' => $this->accountPayload($client->refresh()),
            'message' => 'Voucher চালু হয়েছে।',
        ]);
    }

    /** Existing hotspot user -> self-care token (also used after login). */
    public function login(
        Request $request,
        HotspotApiService $api,
        PortalTokenService $tokens
    ): JsonResponse {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        if ($username === '' || $password === '') {
            return $this->fail('User ID আর password দিন।');
        }

        $auth = $api->authenticate([
            'username' => $username,
            'password' => $password,
            'mac' => (string) $request->input('mac', ''),
            'ip' => (string) $request->input('ip', ''),
        ]);
        if (! $auth['accept'] || ! $auth['client']) {
            return $this->fail($auth['message'] ?: 'User ID বা password ঠিক নেই।');
        }

        $client = $auth['client'];

        return $this->ok([
            'username' => $auth['username'],
            'password' => $auth['password'],
            'portal_token' => $tokens->issue($client),
            'account' => $this->accountPayload($client->refresh()),
        ]);
    }

    /** PIN reset (forgot PIN) — demo OTP, no SMS. */
    public function forgotPin(Request $request): JsonResponse
    {
        return $this->sendOtp($request);
    }

    public function resetPin(Request $request): JsonResponse
    {
        $phone = $this->cleanPhone($request->input('phone'));
        $pin = trim((string) $request->input('pin', ''));

        if (! $this->validPhone($phone)) {
            return $this->fail('মোবাইল নম্বর ঠিক নেই।');
        }
        // The app verifies the code with /verify-otp first, which consumes the
        // raw OTP. Trust that verified flag here (same as register/voucher),
        // so the send -> verify -> reset sequence works end to end.
        if (! $this->isVerified($phone)) {
            return $this->fail('প্রথমে OTP দিয়ে মোবাইল নম্বর যাচাই করুন।', 'verify_phone');
        }
        if (! preg_match('/^\d{4}$/', $pin)) {
            return $this->fail('৪ ডিজিটের নতুন PIN দিন।');
        }

        $client = Client::withoutGlobalScopes()
            ->where('phone', $phone)
            ->where('admin_id', $this->adminId())
            ->latest('id')
            ->first();
        if (! $client) {
            return $this->fail('এই নম্বরে কোনো account পাওয়া যায়নি।');
        }

        $client->setPin($pin);
        Cache::forget($this->otpKey($phone));
        Cache::forget($this->verifiedKey($phone));

        return $this->ok(['message' => 'PIN রিসেট হয়েছে। এখন লগইন করুন।']);
    }

    /**
     * The app polls this after opening the gateway page. Once the gateway
     * callback has flagged the transaction verified, provision the account and
     * return the hotspot credentials + self-care token.
     */
    public function paymentStatus(
        Request $request,
        SelfRegistrationService $selfReg,
        PortalTokenService $tokens
    ): JsonResponse {
        $invoice = trim((string) $request->query('invoice', ''));
        if ($invoice === '') {
            return $this->fail('Invoice দিন।');
        }

        $txn = Transaction::withoutGlobalScopes()
            ->with(['client', 'sellingPackage'])
            ->where('payment_ref', $invoice)
            ->whereIn('type', ['self_registration', 'package_purchase'])
            ->latest()
            ->first();
        if (! $txn) {
            return $this->fail('Payment request পাওয়া যায়নি।', 'not_found');
        }

        $response = (array) $txn->gateway_response;
        if (empty($response['payment_verified'])) {
            return $this->ok(['status' => 'pending', 'invoice' => $invoice]);
        }

        try {
            if ($txn->status !== 'completed') {
                if ($txn->type === 'package_purchase' && $txn->client && $txn->sellingPackage) {
                    $password = (string) ($txn->sender_number ?: $txn->client->phone);
                    $selfReg->topUp($txn->client, $txn->sellingPackage, $txn, $password);
                } else {
                    $selfReg->complete($txn);
                }
                $txn->refresh()->load('client');
            }

            // Persist the PIN chosen during registration on the new account.
            $pinHash = $response['pin_hash'] ?? null;
            if ($pinHash && $txn->client && ! $txn->client->pin) {
                $txn->client->update(['pin' => $pinHash, 'pin_set_at' => now()]);
            }

            $credentials = (array) ($txn->gateway_response['credentials'] ?? []);
            $client = $txn->client;

            return $this->ok([
                'status' => 'completed',
                'invoice' => $invoice,
                'username' => $credentials['username'] ?? $client?->username,
                'password' => $credentials['password'] ?? '',
                'portal_token' => $client ? $tokens->issue($client) : '',
                'account' => $client ? $this->accountPayload($client->refresh()) : null,
            ]);
        } catch (\Throwable $e) {
            return $this->fail('Payment verified কিন্তু account চালু করা যায়নি: '.$e->getMessage(), 'provision_failed');
        }
    }

    // ------------------------------------------------------------ self-care

    public function account(Request $request): JsonResponse
    {
        $client = $request->attributes->get('portal_client');
        if (! $client instanceof Client) {
            return $this->fail('Login required.', 'unauthorized', 401);
        }

        return $this->ok($this->accountPayload($client->fresh() ?: $client));
    }

    public function packages(PaymentService $pay): JsonResponse
    {
        return $this->ok([
            'packages' => $this->packageList($this->adminId()),
            'gateways' => $this->realGateways($pay),
        ]);
    }

    /** Top up an existing account with a real gateway. */
    public function recharge(
        Request $request,
        PaymentService $pay
    ): JsonResponse {
        $client = $request->attributes->get('portal_client');
        if (! $client instanceof Client) {
            return $this->fail('Login required.', 'unauthorized', 401);
        }

        $method = (string) $request->input('method', '');
        $packageId = (int) $request->input('selling_package_id', 0);
        $allowed = array_column($this->realGateways($pay), 'id');
        if (! in_array($method, $allowed, true)) {
            return $this->fail('কোনো real payment gateway সেট করা নেই। অ্যাডমিনে gateway চালু করে দিন।', 'no_gateway');
        }

        $package = SellingPackage::with('basePackage')
            ->where('admin_id', $client->admin_id)
            ->where('status', true)
            ->find($packageId);
        if (! $package) {
            return $this->fail('প্যাকেজ পাওয়া যায়নি।');
        }

        $phone = (string) ($client->phone ?: '');
        if (! $this->validPhone($phone)) {
            return $this->fail('আপনার account-এ mobile number save নেই। অ্যাডমিনের সাথে যোগাযোগ করুন।');
        }

        $invoice = 'LND-'.strtoupper(Str::random(10));
        $result = $pay->processPayment($method, (float) $package->price, $invoice, $phone);
        if (empty($result['success'])) {
            return $this->fail($result['message'] ?? 'Payment শুরু করা যায়নি।');
        }

        Transaction::create([
            'admin_id' => $client->admin_id,
            'client_id' => $client->id,
            'type' => 'package_purchase',
            'method' => $method,
            'amount' => $package->price,
            'fee' => 0,
            'net_amount' => $package->price,
            'selling_package_id' => $package->id,
            'payment_ref' => $invoice,
            'sender_number' => $phone,
            'status' => 'pending',
            'notes' => 'Top-up via Net Doctor app',
            'gateway_response' => $result,
        ]);

        return $this->ok([
            'invoice' => $invoice,
            'package' => $package->name,
            'amount' => (float) $package->price,
            'payment' => $result,
            'redirect_url' => $result['redirect_url'] ?? ($result['webview_url'] ?? ($result['payment_url'] ?? '')),
            'poll_url' => 'portal/payment-status?invoice='.$invoice,
        ]);
    }

    public function changePin(Request $request): JsonResponse
    {
        $client = $request->attributes->get('portal_client');
        if (! $client instanceof Client) {
            return $this->fail('Login required.', 'unauthorized', 401);
        }

        $current = (string) $request->input('current_pin', '');
        $new = trim((string) $request->input('new_pin', ''));
        if (! $client->pin || ! Hash::check($current, $client->pin)) {
            return $this->fail('বর্তমান PIN মিলছে না।');
        }
        if (! preg_match('/^\d{4}$/', $new)) {
            return $this->fail('৪ ডিজিটের নতুন PIN দিন।');
        }

        $client->setPin($new);

        return $this->ok(['message' => 'PIN বদলে গেছে।']);
    }

    /** "MAC Fresh" — release the MAC bound to this account. */
    public function macUnlock(Request $request): JsonResponse
    {
        $client = $request->attributes->get('portal_client');
        if (! $client instanceof Client) {
            return $this->fail('Login required.', 'unauthorized', 401);
        }

        $client->update([
            'mac_address' => null,
            'mac_reset_at' => now(),
            'mikrotik_bound' => false,
        ]);

        return $this->ok([
            'message' => 'MAC binding রিমুভ করা হয়েছে। এখন “Use device MAC” সেট করে নতুন করে লগইন করুন।',
            'account' => $this->accountPayload($client->refresh()),
        ]);
    }

    // --------------------------------------------------------------- helpers

    /** Which tenant's packages the app shows. */
    private function adminId(): int
    {
        $configured = Setting::get('portal_admin_id');
        if ($configured) {
            return (int) $configured;
        }

        return (int) (SelfRegistrationLanding::query()
            ->where('status', true)
            ->value('admin_id')
            ?: SellingPackage::query()->where('status', true)->value('admin_id')
            ?: 0);
    }

    /** Only gateways the operator switched on AND fully configured — demo excluded. */
    private function realGateways(PaymentService $pay): array
    {
        $labels = [
            'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket',
            'dgepay' => 'DGE Pay', 'eps' => 'EPS', 'paystation' => 'PayStation',
        ];
        $out = [];
        foreach ($labels as $id => $label) {
            try {
                if ($pay->isEnabled($id) && $pay->isConfigured($id)) {
                    $out[] = ['id' => $id, 'label' => $label];
                }
            } catch (\Throwable) {
                // A broken gateway config must never break the app.
            }
        }

        return $out;
    }

    private function packageList(int $adminId): array
    {
        $query = SellingPackage::with(['basePackage', 'router'])
            ->where('status', true);
        if ($adminId > 0) {
            $query->where('admin_id', $adminId);
        }

        return $query->orderBy('price')->get()->map(fn (SellingPackage $sp) => [
            'id' => $sp->id,
            'name' => $sp->name,
            'price' => (float) $sp->price,
            'duration' => $sp->getDurationText(),
            'duration_minutes' => (int) ($sp->duration_value ?: ($sp->basePackage?->duration_value ?: 1440)),
            'description' => $sp->basePackage?->name ?? '',
            'speed' => $sp->basePackage?->rate_limit ?? '',
        ])->all();
    }

    private function accountPayload(Client $client): array
    {
        $client->loadMissing(['package', 'sellingPackage', 'router', 'activeSession', 'transactions']);
        $package = $client->sellingPackage ?? $client->package;
        $expire = $client->expire_at;
        $session = $client->activeSession;

        return [
            'username' => $client->username,
            'client_id' => $client->client_id,
            'full_name' => $client->full_name,
            'phone' => $client->phone,
            'status' => $client->status,
            'is_active' => (bool) $client->is_active,
            'is_expired' => $client->isExpired(),
            'package_name' => $package?->name ?: '—',
            'duration' => $package?->getDurationText() ?? '',
            'expire_at' => $expire?->toDateTimeString(),
            'days_left' => $expire && $expire->isFuture() ? (int) now()->diffInDays($expire, false) : 0,
            'balance' => (float) $client->balance,
            'mac_address' => $client->mac_address,
            'speed_profile' => $client->speed_profile,
            'router' => $client->router?->name,
            'session' => $session ? [
                'ip' => $session->ip_address,
                'mac' => $session->mac_address,
                'uptime' => $session->uptime,
                'started_at' => $session->started_at?->toDateTimeString(),
            ] : null,
            'history' => $client->transactions()->latest()->limit(8)->get()->map(fn (Transaction $t) => [
                'invoice' => $t->payment_ref,
                'package' => $t->sellingPackage?->name ?? '',
                'amount' => (float) $t->amount,
                'method' => $t->method,
                'status' => $t->status,
                'date' => $t->created_at?->toDateTimeString(),
            ])->all(),
        ];
    }

    private function demoOtp(): string
    {
        $code = trim((string) Setting::get('portal_demo_otp', '123456'));

        return preg_match('/^\d{4,8}$/', $code) ? $code : '123456';
    }

    private function cleanPhone(mixed $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    private function validPhone(string $phone): bool
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', $phone);
    }

    private function otpKey(string $phone): string
    {
        return 'portal.otp.'.$phone;
    }

    private function verifiedKey(string $phone): string
    {
        return 'portal.verified.'.$phone;
    }

    private function isVerified(string $phone): bool
    {
        return (bool) Cache::get($this->verifiedKey($phone), false);
    }

    private function consumeVerified(string $phone): void
    {
        Cache::forget($this->verifiedKey($phone));
    }

    private function ok(array $data): JsonResponse
    {
        return response()->json(array_merge(['ok' => true], $data));
    }

    private function fail(string $message, string $code = 'error', int $status = 200): JsonResponse
    {
        return response()->json(['ok' => false, 'code' => $code, 'message' => $message], $status);
    }
}
