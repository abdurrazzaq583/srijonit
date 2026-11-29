<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\HotspotApiConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Operator console for the hotspot HTTP API.
 *
 * Everything the router needs to call the endpoint (URL, router key, mode and
 * a ready-to-upload login.html) is shown here, so the MikroTik side can be set
 * up without editing .env or reading source.
 */
class HotspotApiSettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings.hotspot-api', [
            'settings' => Setting::getGroup('hotspot_api'),
            'enabled' => HotspotApiConfig::enabled(),
            'mode' => HotspotApiConfig::mode(),
            'token' => HotspotApiConfig::token(),
            'endpoint' => HotspotApiConfig::endpoint(),
            'format' => (string) config('hotspot.format', 'text'),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:auto,radius,api'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        Setting::set('hotspot_api_enabled', $request->boolean('enabled') ? '1' : '0', 'hotspot_api');
        Setting::set('hotspot_api_mode', $validated['mode'], 'hotspot_api');

        HotspotApiConfig::flush();

        return redirect()->route('admin.settings.hotspotApi')
            ->with('success', 'Hotspot API settings saved.');
    }

    public function rotateToken()
    {
        $token = Str::random(48);

        Setting::set('hotspot_api_token', $token, 'hotspot_api');

        HotspotApiConfig::flush();

        return redirect()->route('admin.settings.hotspotApi')
            ->with('success', 'New router key generated. Re-download login.html and update every router.')
            ->with('hotspot_api_token', $token);
    }

    /**
     * A RouterOS-ready login page with the endpoint and router key baked in.
     * The operator uploads it to the hotspot html directory and the router
     * starts posting credentials to billing.
     */
    public function downloadLoginPage()
    {
        $html = view('client.hotspot-api-login', [
            'endpoint' => HotspotApiConfig::endpoint(),
            'token' => HotspotApiConfig::token(),
            'brand' => Setting::get('site_name') ?: config('app.name', 'WiFi'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="login.html"',
        ]);
    }
}
