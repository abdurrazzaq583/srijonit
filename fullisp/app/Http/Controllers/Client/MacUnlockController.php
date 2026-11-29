<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\MacUnlockService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class MacUnlockController extends Controller
{
    public function __construct(private MacUnlockService $macUnlockService) {}

    public function show(Request $request)
    {
        if (! $this->macUnlockService->isEnabled()) {
            return view('client.mac-unlock.show')->with('disabled', true);
        }

        if ($request->has('mac') || $request->has('ip')) {
            session([
                'mac_unlock_mac' => $request->get('mac'),
                'mac_unlock_ip' => $request->get('ip'),
            ]);
        }

        $phone = session('mac_unlock_phone');
        $verified = (bool) session('mac_unlock_verified');

        $step = 'phone';
        if ($phone) {
            $step = $this->macUnlockService->requiresOtp() && ! $verified ? 'otp' : 'confirm';
        }

        $clients = $phone ? $this->macUnlockService->findEligibleClients($phone) : collect();

        return view('client.mac-unlock.show', [
            'disabled' => false,
            'step' => $step,
            'phone' => $phone,
            'clients' => $clients,
            'requiresOtp' => $this->macUnlockService->requiresOtp(),
            'demoMode' => $this->macUnlockService->demoMode(),
            'detectedMac' => session('mac_unlock_mac'),
            'detectedIp' => session('mac_unlock_ip'),
        ]);
    }

    public function submitPhone(Request $request)
    {
        if (! $this->macUnlockService->isEnabled()) {
            return redirect()->route('mac-unlock.show')->with('error', 'Device change is currently disabled.');
        }

        $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ]);

        $phone = $request->phone;

        if (! RateLimiter::attempt(
            'mac-unlock:phone:'.$phone,
            $this->macUnlockService->rateLimitPerMinute(),
            fn () => true,
            60
        )) {
            return redirect()->route('mac-unlock.show')->with('error', 'Too many attempts. Please try again later.');
        }

        $clients = $this->macUnlockService->findEligibleClients($phone);

        if ($clients->isEmpty()) {
            return redirect()->route('mac-unlock.show')
                ->with('error', 'No active internet account was found with this phone number.');
        }

        session(['mac_unlock_phone' => $phone, 'mac_unlock_verified' => false]);
        session()->forget('mac_unlock_otp_verified');

        if ($this->macUnlockService->requiresOtp()) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $this->smsService()->send($phone, 'Your device change OTP is '.$code);

            session([
                'mac_unlock_otp_code' => $code,
                'mac_unlock_otp_expires' => now()->addMinutes(10)->timestamp,
            ]);

            if ($this->macUnlockService->demoMode()) {
                session(['mac_unlock_demo_otp' => $code]);

                return redirect()->route('mac-unlock.show')
                    ->with('success', 'Demo mode: SMS is not configured, so the OTP is shown below.');
            }

            return redirect()->route('mac-unlock.show')->with('success', 'OTP sent to '.$phone);
        }

        session(['mac_unlock_verified' => true]);

        return redirect()->route('mac-unlock.show');
    }

    public function submitOtp(Request $request)
    {
        $phone = session('mac_unlock_phone');

        if (! $phone) {
            return redirect()->route('mac-unlock.show')->with('error', 'Please enter your phone number first.');
        }

        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $code = session('mac_unlock_otp_code');
        $expires = session('mac_unlock_otp_expires');

        if (! $code || ! $expires || now()->timestamp > (int) $expires) {
            return back()->with('error', 'OTP expired. Please request a new code.');
        }

        if (! hash_equals((string) $code, (string) $request->code)) {
            return back()->with('error', 'Invalid OTP code. Please try again.');
        }

        session(['mac_unlock_verified' => true, 'mac_unlock_otp_verified' => true]);
        session()->forget(['mac_unlock_otp_code', 'mac_unlock_otp_expires', 'mac_unlock_demo_otp']);

        return redirect()->route('mac-unlock.show')->with('success', 'Phone verified successfully.');
    }

    public function confirm(Request $request)
    {
        $phone = session('mac_unlock_phone');

        if (! $phone) {
            return redirect()->route('mac-unlock.show')->with('error', 'Please enter your phone number first.');
        }

        if ($this->macUnlockService->requiresOtp() && ! session('mac_unlock_verified')) {
            return redirect()->route('mac-unlock.show')->with('error', 'Please verify your phone number first.');
        }

        $clients = $this->macUnlockService->findEligibleClients($phone);

        if ($clients->isEmpty()) {
            return redirect()->route('mac-unlock.show')
                ->with('error', 'No active internet account was found with this phone number.');
        }

        if (! RateLimiter::attempt(
            'mac-unlock:phone:'.$phone,
            $this->macUnlockService->rateLimitPerMinute(),
            fn () => true,
            60
        )) {
            return back()->with('error', 'Too many device change attempts. Please try again later.');
        }

        foreach ($clients as $client) {
            if ($this->macUnlockService->usedToday($client->id) >= $this->macUnlockService->maxPerDay()) {
                return back()->with('error', 'Too many device unlock attempts for this phone today. Please try again tomorrow.');
            }
        }

        $verificationMethod = session('mac_unlock_otp_verified') ? 'otp' : 'none';

        $result = $this->macUnlockService->clearPhoneBindings($clients, $verificationMethod, $request->ip());

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        session([
            'mac_unlock_phone' => $phone,
            'mac_unlock_count' => $result['cleared'],
            'mac_unlock_usernames' => $clients->pluck('username')->all(),
        ]);

        return redirect()->route('mac-unlock.success')
            ->with('success', $result['message']);
    }

    public function success()
    {
        $phone = session('mac_unlock_phone');
        $count = (int) session('mac_unlock_count');
        $usernames = session('mac_unlock_usernames', []);

        if (! $phone || ! $count) {
            return redirect()->route('mac-unlock.show');
        }

        return view('client.mac-unlock.success', [
            'phone' => $phone,
            'count' => $count,
            'usernames' => $usernames,
        ]);
    }

    public function reset()
    {
        session()->forget([
            'mac_unlock_phone',
            'mac_unlock_verified',
            'mac_unlock_otp_code',
            'mac_unlock_otp_expires',
            'mac_unlock_demo_otp',
            'mac_unlock_otp_verified',
            'mac_unlock_mac',
            'mac_unlock_ip',
            'mac_unlock_client_id',
            'mac_unlock_count',
            'mac_unlock_usernames',
        ]);

        return redirect()->route('mac-unlock.show');
    }

    private function smsService(): SmsService
    {
        return app(SmsService::class);
    }
}
