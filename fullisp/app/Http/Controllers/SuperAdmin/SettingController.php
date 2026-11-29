<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SuperSetting;
use App\Services\RadiusConfig;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $systemSettings = config('saas.system_settings', []);
        $gateways = ['dgepay', 'eps', 'paystation'];

        return view('sa.settings', compact('systemSettings', 'gateways'));
    }

    public function update(Request $request)
    {
        // Super Admin payment gateways (collected from ISP admins)
        foreach (['dgepay', 'eps', 'paystation'] as $gw) {
            SuperSetting::set("sa_{$gw}_enabled", $request->boolean("sa_{$gw}_enabled") ? '1' : '0', 'sa_gateway');
            foreach (['client_id', 'client_secret', 'client_api_key', 'username', 'password', 'hash_key', 'merchant_id', 'store_id'] as $field) {
                if ($request->has("sa_{$gw}_{$field}")) {
                    SuperSetting::set("sa_{$gw}_{$field}", $request->input("sa_{$gw}_{$field}"), 'sa_gateway');
                }
            }
            if ($request->has("sa_{$gw}_api_url")) {
                SuperSetting::set("sa_{$gw}_api_url", $request->input("sa_{$gw}_api_url"), 'sa_gateway');
            }
        }

        // System level API / RADIUS settings (read-only for ISP admins)
        foreach (config('saas.system_settings', []) as $key) {
            if ($request->has($key)) {
                SuperSetting::set($key, $request->input($key), 'system');
            }
        }

        // The RADIUS client reads these values, and it memoises them.
        RadiusConfig::flush();

        // SaaS defaults
        SuperSetting::set('default_monthly_fee', $request->input('default_monthly_fee', 0), 'saas');
        SuperSetting::set('default_user_limit', $request->input('default_user_limit', 100), 'saas');

        return back()->with('success', 'Super admin settings saved.');
    }
}
