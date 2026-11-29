<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\LoginPage;
use App\Models\Setting;
use App\Services\HotspotService;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class HotspotController extends Controller
{
    private HotspotService $hotspotService;

    private SmsService $smsService;

    public function __construct(HotspotService $hotspotService, SmsService $smsService)
    {
        $this->hotspotService = $hotspotService;
        $this->smsService = $smsService;
    }

    public function showLogin()
    {
        $loginSettings = Setting::getGroup('login_page');
        $pageConfig = array_merge(LoginPage::getPageConfig(), [
            'title' => $loginSettings['login_title'] ?? 'Welcome to WiFi',
            'subtitle' => $loginSettings['login_subtitle'] ?? 'Connect to Internet',
            'logo' => $loginSettings['login_logo'] ?? '',
            'footer_text' => $loginSettings['login_footer_text'] ?? 'Powered by Hotspot Manager',
            'primary_color' => $loginSettings['login_primary_color'] ?? '#3b82f6',
            'show_register_button' => filter_var($loginSettings['login_enable_registration'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'show_voucher_field' => filter_var($loginSettings['login_enable_voucher'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        $linkLogin = request()->query('link-login-only', request()->query('link_login_only', ''));
        $dst = request()->query('link-orig', request()->query('dst', 'https://www.google.com'));
        $mac = request()->query('mac', '');
        $ip = request()->query('ip', '');
        $username = request()->query('username', '');
        $server = request()->query('server', '');
        $error = request()->query('error', '');

        return view('hotspot.login', compact(
            'pageConfig',
            'linkLogin',
            'dst',
            'mac',
            'ip',
            'username',
            'server',
            'error'
        ));
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $mac = $request->input('mac', $request->query('mac', ''));
        $ip = $request->input('ip', $request->query('ip', ''));
        $linkLogin = $request->input('link_login', $request->query('link-login-only', $request->query('link_login_only', '')));
        $dst = $request->input('dst', 'https://www.google.com');

        $result = $this->hotspotService->handleLogin(
            $request->username,
            $request->password,
            $mac,
            $ip
        );

        if ($result['success']) {
            $client = $result['client'];

            if ($linkLogin) {
                return view('client.auto-login', [
                    'username' => $client->username,
                    'password' => $request->password,
                    'loginUrl' => $linkLogin,
                    'dst' => $dst,
                    'pageName' => Setting::get('login_title', 'Hotspot'),
                ]);
            }

            return view('hotspot.success', [
                'client' => $client,
                'message' => $result['message'],
            ]);
        }

        $params = array_filter([
            'link_login_only' => $linkLogin,
            'mac' => $mac,
            'ip' => $ip,
            'dst' => $dst,
            'error' => $result['message'],
        ]);

        return redirect()->route('hotspot.login', $params);
    }

    public function phonePinLogin(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'pin' => 'required|string',
        ]);

        $mac = $request->input('mac', $request->query('mac', ''));
        $ip = $request->input('ip', $request->query('ip', ''));
        $linkLogin = $request->input('link_login', $request->query('link-login-only', $request->query('link_login_only', '')));
        $dst = $request->input('dst', 'https://www.google.com');
        $server = $request->input('server', $request->query('server', ''));
        $targetRouterId = $request->input('router_id');

        $result = $this->hotspotService->handlePhonePinLogin(
            $request->phone,
            $request->pin,
            $targetRouterId ? (int) $targetRouterId : null,
            $server,
            $mac,
            $ip
        );

        if ($result['success']) {
            $client = $result['client'];

            if (! empty($result['username']) && ! empty($result['password'])) {
                $loginUrl = $result['loginUrl'] ?? $linkLogin;

                if ($loginUrl) {
                    return view('client.auto-login', [
                        'username' => $result['username'],
                        'password' => $result['password'],
                        'loginUrl' => $loginUrl,
                        'dst' => $dst,
                        'pageName' => Setting::get('login_title', 'Hotspot'),
                    ]);
                }
            }

            return view('hotspot.success', [
                'client' => $client,
                'message' => $result['message'],
            ]);
        }

        $params = array_filter([
            'link_login_only' => $linkLogin,
            'mac' => $mac,
            'ip' => $ip,
            'dst' => $dst,
            'server' => $server,
            'error' => $result['message'],
        ]);

        return redirect()->route('hotspot.login', $params);
    }

    public function voucherLogin(Request $request)
    {
        $request->validate([
            'voucher_code' => 'required|string',
        ]);

        $result = $this->hotspotService->handleVoucherLogin($request->voucher_code);

        if ($result['success']) {
            $client = $result['client'];

            return view('hotspot.success', [
                'client' => $client,
                'message' => $result['message'],
                'package' => $result['package'] ?? null,
            ]);
        }

        return redirect()->route('hotspot.login')
            ->with('error', $result['message']);
    }

    public function status(Request $request)
    {
        $username = $request->query('username', '');

        if (! $username) {
            return response()->json([
                'status' => 'error',
                'message' => 'No username provided',
            ]);
        }

        $client = Client::where('username', $username)->first();

        if (! $client) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'username' => $client->username,
            'is_active' => $client->is_active,
            'expire_at' => $client->expire_at?->toDateTimeString(),
            'package' => $client->package?->name,
            'is_expired' => $client->isExpired(),
        ]);
    }

    public function showForgot(): View
    {
        $phone = session('hotspot_forgot_phone');
        $verified = (bool) session('hotspot_forgot_verified');

        $step = 'phone';

        if ($phone) {
            $step = $verified ? 'confirm' : 'otp';
        }

        return view('hotspot.forgot', [
            'step' => $step,
            'phone' => $phone,
            'demoMode' => ! $this->smsService->configured(),
        ]);
    }

    public function submitForgotPhone(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ]);

        $phone = $request->phone;

        if (! RateLimiter::attempt('hotspot-forgot:phone:'.$phone, 5, fn () => true, 60)) {
            return back()->with('error', 'Too many attempts. Please try again later.');
        }

        $client = Client::where('phone', $phone)->first();

        if (! $client) {
            return back()->with('error', 'No account found with this phone number.');
        }

        session(['hotspot_forgot_phone' => $phone, 'hotspot_forgot_verified' => false]);
        session()->forget(['hotspot_forgot_otp_verified']);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->smsService->send($phone, 'Your WiFi PIN reset OTP is '.$code);

        session([
            'hotspot_forgot_otp_code' => $code,
            'hotspot_forgot_otp_expires' => now()->addMinutes(10)->timestamp,
        ]);

        if (! $this->smsService->configured()) {
            session(['hotspot_forgot_demo_otp' => $code]);

            return redirect()->route('hotspot.forgot')
                ->with('success', 'Demo mode: SMS is not configured, so the OTP is shown below.');
        }

        return redirect()->route('hotspot.forgot')->with('success', 'OTP sent to '.$phone);
    }

    public function submitForgotOtp(Request $request)
    {
        $phone = session('hotspot_forgot_phone');

        if (! $phone) {
            return redirect()->route('hotspot.forgot');
        }

        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $code = session('hotspot_forgot_otp_code');
        $expires = session('hotspot_forgot_otp_expires');

        if (! $code || ! $expires || now()->timestamp > (int) $expires) {
            return back()->with('error', 'OTP expired. Please request a new code.');
        }

        if (! hash_equals((string) $code, (string) $request->code)) {
            return back()->with('error', 'Invalid OTP code. Please try again.');
        }

        session([
            'hotspot_forgot_verified' => true,
            'hotspot_forgot_otp_verified' => true,
        ]);

        session()->forget([
            'hotspot_forgot_otp_code',
            'hotspot_forgot_otp_expires',
            'hotspot_forgot_demo_otp',
        ]);

        return redirect()->route('hotspot.forgot')->with('success', 'Phone verified. Set your new PIN below.');
    }

    public function confirmPinReset(Request $request)
    {
        $phone = session('hotspot_forgot_phone');

        if (! $phone) {
            return redirect()->route('hotspot.forgot')->with('error', 'Please enter your phone number first.');
        }

        if (! session('hotspot_forgot_verified')) {
            return redirect()->route('hotspot.forgot')->with('error', 'Please verify your phone number first.');
        }

        $request->validate([
            'pin' => 'required|digits_between:4,6',
            'pin_confirmation' => 'required|same:pin',
        ]);

        $client = Client::where('phone', $phone)->first();

        if (! $client) {
            return redirect()->route('hotspot.forgot')->with('error', 'No account found with this phone number.');
        }

        $client->setPin($request->pin);

        session()->forget([
            'hotspot_forgot_phone',
            'hotspot_forgot_verified',
            'hotspot_forgot_otp_verified',
            'hotspot_forgot_otp_code',
            'hotspot_forgot_otp_expires',
            'hotspot_forgot_demo_otp',
        ]);

        return redirect()->route('hotspot.login')->with('success', 'PIN reset successful. Login with your new PIN.');
    }

    public function resetForgot(): RedirectResponse
    {
        session()->forget([
            'hotspot_forgot_phone',
            'hotspot_forgot_verified',
            'hotspot_forgot_otp_verified',
            'hotspot_forgot_otp_code',
            'hotspot_forgot_otp_expires',
            'hotspot_forgot_demo_otp',
        ]);

        return redirect()->route('hotspot.forgot');
    }
}
