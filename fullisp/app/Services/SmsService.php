<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private \Closure $setting;

    public function __construct(?callable $setting = null)
    {
        $this->setting = $setting
            ? \Closure::fromCallable($setting)
            : static fn (string $key, $default = null) => Setting::get($key, $default);
    }

    /**
     * Whether a real SMS provider has been configured in Settings.
     * When not configured the service runs in demo mode and OTPs are
     * displayed on screen / written to the log instead of being sent.
     */
    public function configured(): bool
    {
        $get = $this->setting;

        return filled($get('sms_provider_url')) && filled($get('sms_provider_api_key'));
    }

    public function send(string $phone, string $message): array
    {
        if (! $this->configured()) {
            Log::info("[SMS demo mode] To {$phone}: {$message}");

            return [
                'demo' => true,
                'success' => true,
                'message' => 'SMS not configured - delivered in demo mode only',
            ];
        }

        $get = $this->setting;

        $url = $get('sms_provider_url');
        $apiKey = $get('sms_provider_api_key');
        $senderId = $get('sms_sender_id');

        try {
            $response = Http::timeout(15)->post($url, array_filter([
                'api_key' => $apiKey,
                'sender_id' => $senderId ?: null,
                'to' => $phone,
                'message' => $message,
            ]));

            $ok = $response->successful() || $response->json('status') === 'success';

            if (! $ok) {
                Log::warning("[SMS] Provider returned error for {$phone}: ".$response->body());
            }

            return [
                'success' => $ok,
                'demo' => false,
                'message' => $ok ? 'SMS sent' : 'SMS provider rejected the request',
                'raw' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error("[SMS] Send failed for {$phone}: {$e->getMessage()}");

            return [
                'success' => false,
                'demo' => false,
                'message' => 'SMS sending failed',
            ];
        }
    }
}
