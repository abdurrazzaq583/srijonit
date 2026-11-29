<?php

use App\Http\Controllers\Admin\AiIntelligenceController;
use App\Http\Controllers\Api\DoctorReportController;
use App\Http\Controllers\Api\HotspotAuthController;
use App\Http\Controllers\Api\HotspotPortalController;
use App\Http\Controllers\Api\LogsApiController;
use App\Http\Controllers\Api\MikrotikPushController;
use App\Http\Controllers\Api\RadiusAuthorizeController;
use App\Http\Controllers\Api\TrafficApiController;
use Illuminate\Support\Facades\Route;

// MikroTik Push Callback — authenticated by a shared secret on the request,
// because the router has no session to send. See MikrotikPushController.
Route::post('/mikrotik-callback', [MikrotikPushController::class, 'callback'])->middleware('throttle:60,1');

// AI diagnostics — looks up a subscriber by phone or username and returns live
// platform state, so it is restricted to callers holding AI_API_TOKEN and is
// rate limited. It is deliberately not reachable without a credential: an open
// endpoint here leaks customer and router data and can be driven up a bill.
Route::match(['get', 'post'], '/ai/diagnostics', [AiIntelligenceController::class, 'diagnosticsApi'])
    ->middleware(['ai.token', 'throttle:30,1']);

// RADIUS on-demand provisioning - the FreeRADIUS exec hook's only way of
// asking billing whether a subscriber it has never seen may be created now.
// Shared token instead of a session, because the daemon has no browser, and a
// generous limit because one call happens per unknown login attempt: turning a
// real subscriber away costs a portal redirect, while throttling them solves
// nothing the token does not already.
Route::get('/radius/authorize', RadiusAuthorizeController::class)
    ->middleware(['radius.token', 'throttle:1000,1']);

// Hotspot HTTP API ("Login by HTTP") — a router-side login page posts a
// client's username/password here and billing answers Accept/Reject, then
// hands the browser back to the router. Authenticated by a shared router key
// because the caller has no admin session; closed when the key is unset.
Route::match(['get', 'post'], '/hotspot/auth', HotspotAuthController::class)
    ->middleware(['hotspot.token', 'throttle:180,1'])
    ->name('api.hotspot.auth');

// Read-only heartbeat for a client the router already authenticated.
Route::get('/hotspot/status', [HotspotAuthController::class, 'status'])
    ->middleware(['hotspot.token', 'throttle:180,1'])
    ->name('api.hotspot.status');

// Net Doctor diagnostic reports — same router key as the login API. Stored in
// DB and shown under Hotspot Doctor in the admin panel.
Route::post('/doctor/report', [DoctorReportController::class, 'store'])
    ->middleware(['hotspot.token', 'throttle:180,1'])
    ->name('api.doctor.report');

/*
|--------------------------------------------------------------------------
| Net Doctor customer portal API
|--------------------------------------------------------------------------
| Powers the app's register / voucher / package / payment / self-care screens.
| The shared router key guards every call; self-care routes add a signed
| per-customer token (portal.client) on top. OTP is demo-only and payment is
| real-gateways-only by the operator's choice — see HotspotPortalController.
*/
Route::prefix('portal')->middleware(['hotspot.token', 'throttle:120,1'])->group(function () {
    Route::get('bootstrap', [HotspotPortalController::class, 'bootstrap']);
    Route::post('send-otp', [HotspotPortalController::class, 'sendOtp']);
    Route::post('verify-otp', [HotspotPortalController::class, 'verifyOtp']);
    Route::post('register', [HotspotPortalController::class, 'register']);
    Route::post('voucher', [HotspotPortalController::class, 'voucher']);
    Route::post('login', [HotspotPortalController::class, 'login']);
    Route::post('forgot-pin', [HotspotPortalController::class, 'forgotPin']);
    Route::post('reset-pin', [HotspotPortalController::class, 'resetPin']);
    Route::get('payment-status', [HotspotPortalController::class, 'paymentStatus']);

    Route::middleware('portal.client')->group(function () {
        Route::get('account', [HotspotPortalController::class, 'account']);
        Route::get('packages', [HotspotPortalController::class, 'packages']);
        Route::post('recharge', [HotspotPortalController::class, 'recharge']);
        Route::post('change-pin', [HotspotPortalController::class, 'changePin']);
        Route::post('mac-unlock', [HotspotPortalController::class, 'macUnlock']);
    });
});

/*
|--------------------------------------------------------------------------
| Monitoring API (read-only)
|--------------------------------------------------------------------------
| Protected by LOG_API_TOKEN and scoped to LOG_API_ADMIN_ID. Exposes the NAT
| log search, top talkers, RADIUS accounting sessions and SNMP time series for
| dashboards / external tools. Rate limited per token.
*/
Route::prefix('v1')->middleware(['log.token', 'throttle:120,1'])->group(function () {
    Route::get('logs/search', [LogsApiController::class, 'search']);
    Route::get('logs/top-talkers', [LogsApiController::class, 'topTalkers']);
    Route::get('logs/stats', [LogsApiController::class, 'stats']);

    Route::get('radius/sessions', [LogsApiController::class, 'radiusSessions']);
    Route::get('radius/sessions/{username}', [LogsApiController::class, 'radiusHistory']);
    Route::get('radius/top-users', [LogsApiController::class, 'radiusTopUsers']);

    Route::get('traffic/series', [TrafficApiController::class, 'series']);
    Route::get('traffic/health', [TrafficApiController::class, 'health']);
    Route::get('traffic/latest', [TrafficApiController::class, 'latest']);
});
