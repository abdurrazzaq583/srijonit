<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DoctorReport;
use App\Services\MacCompareService;
use App\Services\TelegramAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives a Net Doctor diagnostic report from a phone and stores it so the
 * admin can review it under Hotspot Doctor in the billing panel.
 *
 * Guarded by the same router key as the hotspot login API (VerifyHotspotToken),
 * so only the operator's own app / login page can submit reports. The owning
 * admin is resolved from the submitted hotspot username's Client row.
 *
 * The MAC comparison is done here, not on the phone: `bound_mac` comes from the
 * billing auth reply (captured before login could overwrite it) and
 * `current_mac` is read by the app from the MikroTik /status page. Telegram is
 * best-effort: a notification failure never loses the report.
 */
class DoctorReportController extends Controller
{
    public function store(Request $request, TelegramAlertService $telegram): JsonResponse
    {
        $data = $request->validate([
            'app' => 'nullable|string|max:40',
            'app_version' => 'nullable|string|max:20',
            'report_id' => 'required|string|max:60',
            'checked_at' => 'nullable|date',
            'username' => 'nullable|string|max:100',
            'bound_mac' => 'nullable|string|max:24',
            'current_mac' => 'nullable|string|max:24',
            'device' => 'nullable|array',
            'network' => 'nullable|array',
            'checks' => 'nullable|array',
            'verdict' => 'nullable|array',
        ]);

        $username = trim((string) ($data['username'] ?? ''));
        $client = $username !== ''
            ? Client::withoutGlobalScopes()->where('username', $username)->first()
            : null;

        // Prefer the MAC captured at login; fall back to the stored value.
        $bound = (string) ($data['bound_mac'] ?? '');
        if ($bound === '' && $client) {
            $bound = (string) ($client->mac_address ?? '');
        }
        $mac = MacCompareService::compare($bound, (string) ($data['current_mac'] ?? ''));

        // Put the MAC verdict into the report detail alongside phone-side checks.
        $checks = is_array($data['checks'] ?? null) ? $data['checks'] : [];
        $checks[] = [
            'id' => 'mac_bind',
            'label' => 'Device MAC / Bind MAC',
            'status' => match ($mac['status']) {
                'matched' => 'ok',
                'unknown', 'no_binding' => 'skip',
                default => 'bad',
            },
            'detail' => $mac['message'],
        ];

        $verdict = is_array($data['verdict'] ?? null) ? $data['verdict'] : [];

        try {
            $report = DoctorReport::withoutGlobalScopes()->updateOrCreate(
                ['report_id' => $data['report_id'], 'username' => $username !== '' ? $username : null],
                [
                    'admin_id' => $client?->admin_id,
                    'client_id' => $client?->id,
                    'checked_at' => ! empty($data['checked_at']) ? $data['checked_at'] : now(),
                    'bound_mac' => $mac['old'] ?: null,
                    'current_mac' => $mac['new'] ?: null,
                    'mac_status' => $mac['status'],
                    'mac_message' => $mac['message'],
                    'layer' => (string) ($verdict['layer'] ?? 'unknown'),
                    'title' => (string) ($verdict['title'] ?? ''),
                    'summary' => (string) ($verdict['summary'] ?? ''),
                    'confidence' => (string) ($verdict['confidence'] ?? ''),
                    'device' => $data['device'] ?? null,
                    'network' => $data['network'] ?? null,
                    'checks' => $checks,
                    'payload' => $request->all(),
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Doctor report save failed: '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => 'Could not save report'], 500);
        }

        // Best-effort Telegram notification. The row above is already saved.
        if ($telegram->enabled()) {
            try {
                $text = "🩺 Net Doctor · {$report->report_id}\n"
                    ."User: ".($username !== '' ? $username : '-')."\n"
                    ."Problem: ".($report->title ?: 'unknown')."\n"
                    ."MAC: ".$mac['message']."\n"
                    .($report->summary ?: '');
                $telegram->send($text, [
                    'admin_id' => $report->admin_id,
                    'event' => $mac['status'] === 'changed' ? 'doctor_mac_changed' : 'doctor_report',
                    'severity' => ($report->isHealthy() && $mac['status'] !== 'changed') ? 'info' : 'warning',
                    'title' => 'Net Doctor: '.($report->title ?: $report->report_id),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Doctor report Telegram notification failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'ok' => true,
            'id' => $report->id,
            'report_id' => $report->report_id,
            'mac' => $mac,
        ]);
    }
}
