<?php

namespace App\Services;

use App\Models\NetworkAlert;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Telegram Bot API notifier for the network monitor.
 *
 * Every attempt is persisted in `network_alerts` so the dashboard can show
 * exactly what was sent, when, and what Telegram answered.
 */
class TelegramAlertService
{
    private const API_BASE = 'https://api.telegram.org';

    public function token(): string
    {
        return trim((string) Setting::get('telegram_bot_token', ''));
    }

    public function chatId(): string
    {
        return trim((string) Setting::get('telegram_chat_id', ''));
    }

    public function enabled(): bool
    {
        return (string) Setting::get('telegram_alerts_enabled', '1') === '1'
            && $this->token() !== ''
            && $this->chatId() !== '';
    }

    /**
     * Send a Telegram message and record the attempt.
     *
     * @param  array{admin_id?:int|null, device_id?:int|null, link_id?:int|null, event?:string, severity?:string, title?:string}  $context
     * @return array{ok:bool, message:string}
     */
    public function send(string $message, array $context = []): array
    {
        $alert = NetworkAlert::withoutGlobalScopes()->create([
            'admin_id' => $context['admin_id'] ?? null,
            'device_id' => $context['device_id'] ?? null,
            'link_id' => $context['link_id'] ?? null,
            'event' => $context['event'] ?? 'test',
            'severity' => $context['severity'] ?? 'info',
            'title' => mb_substr($context['title'] ?? 'Network alert', 0, 190),
            'message' => $message,
            'channel' => 'telegram',
            'status' => 'pending',
        ]);

        $token = $this->token();
        $chatId = $this->chatId();

        if ($token === '' || $chatId === '') {
            $alert->update(['status' => 'skipped', 'response' => 'Telegram bot token or chat id is not configured.']);

            return ['ok' => false, 'message' => 'Telegram is not configured.'];
        }

        if ((string) Setting::get('telegram_alerts_enabled', '1') !== '1') {
            $alert->update(['status' => 'skipped', 'response' => 'Telegram alerts are disabled.']);

            return ['ok' => false, 'message' => 'Telegram alerts are disabled.'];
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(self::API_BASE.'/bot'.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => 'true',
                ]);

            $body = $response->body();
            $ok = $response->successful() && (bool) ($response->json('ok') ?? false);

            $alert->update([
                'status' => $ok ? 'sent' : 'failed',
                'response' => mb_substr($body, 0, 2000),
                'sent_at' => $ok ? now() : null,
            ]);

            if (! $ok) {
                Log::warning('Telegram alert failed', ['status' => $response->status(), 'body' => mb_substr($body, 0, 500)]);
            }

            return [
                'ok' => $ok,
                'message' => $ok
                    ? 'Alert sent to Telegram.'
                    : 'Telegram rejected the message: '.mb_substr($body, 0, 200),
            ];
        } catch (\Throwable $e) {
            $alert->update([
                'status' => 'failed',
                'response' => mb_substr($e->getMessage(), 0, 2000),
            ]);

            Log::error('Telegram alert exception: '.$e->getMessage());

            return ['ok' => false, 'message' => 'Telegram request failed: '.$e->getMessage()];
        }
    }

    public function sendTest(?int $adminId = null): array
    {
        $message = "✅ <b>FullISP Network Monitor</b>\n"
            ."Telegram alert channel is working.\n"
            .'Server time: '.now()->format('d M Y H:i:s');

        return $this->send($message, [
            'admin_id' => $adminId,
            'event' => 'test',
            'severity' => 'info',
            'title' => 'Telegram test message',
        ]);
    }
}
