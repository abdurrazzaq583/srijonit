<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MacUnlockLog;
use App\Models\SelfRegistrationLanding;
use App\Models\Setting;
use App\Services\Ai\AiSettings;
use App\Services\Ai\LlmClient;
use App\Services\AiIntelligenceService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $settingsData = $request->input('settings', []);

        $flatFields = $request->only([
            'site_name', 'site_description', 'contact_email', 'contact_phone',
            'currency', 'timezone', 'theme_color',
        ]);

        $gatewayFields = $request->only([
            'active_gateway',
            'bkash_enabled', 'bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password',
            'rocket_enabled', 'rocket_user_id', 'rocket_password', 'rocket_api_key', 'rocket_secret_key',
            'nagad_enabled', 'nagad_merchant_id', 'nagad_public_key', 'nagad_private_key', 'nagad_api_url',
            'sslcommerz_enabled', 'sslcommerz_store_id', 'sslcommerz_store_password', 'sslcommerz_sandbox',
            'aamarpay_enabled', 'aamarpay_merchant_id', 'aamarpay_secret_key', 'aamarpay_sandbox',
            'shurjopay_enabled', 'shurjopay_username', 'shurjopay_password', 'shurjopay_api_url',
            'portwallet_enabled', 'portwallet_merchant_id', 'portwallet_secret_key',
            'moneybag_enabled', 'moneybag_store_id', 'moneybag_store_password',
            'dgepay_enabled', 'dgepay_client_id', 'dgepay_client_secret', 'dgepay_client_api_key', 'dgepay_api_url',
            'eps_enabled', 'eps_username', 'eps_password', 'eps_hash_key', 'eps_merchant_id', 'eps_store_id', 'eps_api_url',
            'paystation_enabled', 'paystation_merchant_id', 'paystation_password', 'paystation_api_url',
        ]);

        $allFields = array_merge($flatFields, $gatewayFields, $settingsData);

        foreach ($allFields as $key => $value) {
            Setting::set($key, $value, 'payment');
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Settings saved successfully');
    }

    public function loginPage()
    {
        $loginPageSettings = Setting::getGroup('login_page');

        return view('admin.settings.login-page', [
            'settings' => $loginPageSettings,
            'loginSettings' => $loginPageSettings,
        ]);
    }

    public function updateLoginPage(Request $request)
    {
        $fields = $request->only([
            'title', 'subtitle', 'text', 'bg_color', 'primary_color', 'text_color', 'card_bg',
            'logo_url', 'bg_image_url', 'show_password', 'show_register', 'show_voucher',
            'custom_css', 'company_name', 'company_address', 'support_number',
            'overview_title', 'overview_text',
        ]);

        foreach ($fields as $key => $value) {
            Setting::set($key, $value, 'login_page');
        }

        // ক্যারোসেল ছবি আপলোড
        $carousel = array_values(array_filter((array) json_decode((string) Setting::get('carousel_images'), true)));
        if ($request->boolean('carousel_clear')) {
            $carousel = [];
        }

        if ($request->hasFile('carousel_images')) {
            foreach ($request->file('carousel_images') as $file) {
                if ($file && $file->isValid()) {
                    $name = 'carousel-'.time().'-'.Str::random(6).'.'.$file->getClientOriginalExtension();
                    $file->move(public_path('uploads/carousel'), $name);
                    $carousel[] = '/uploads/carousel/'.$name;
                }
            }
        }

        // ক্যারোসেল থেকে বাদ দেওয়া ছবিটি সরান
        if ($request->filled('carousel_remove')) {
            $carousel = array_values(array_diff($carousel, [(string) $request->carousel_remove]));
        }

        Setting::set('carousel_images', json_encode(array_values(array_unique($carousel))), 'login_page');

        return redirect()->route('admin.settings.loginPage')
            ->with('success', 'Login page settings saved successfully');
    }

    public function downloadHotspotFiles()
    {
        $settings = Setting::getGroup('login_page');
        $zip = new \ZipArchive;
        $zipFileName = 'srijonwifi.zip';
        $zipPath = storage_path($zipFileName);

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Cannot create zip file');
        }

        // Generate dynamic login.html
        $loginContent = view('client.dynamic-login', ['settings' => $settings])->render();
        $zip->addFromString('login.html', $loginContent);

        // Add other files (assuming base files are in public/hotspot-base/New Torongo)
        $baseDir = public_path('hotspot-base/New Torongo');
        if (File::exists($baseDir)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($baseDir));
            foreach ($files as $name => $file) {
                if (! $file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($baseDir) + 1);
                    $zip->addFile($filePath, $relativePath);
                }
            }
        }

        $zip->close();

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    public function landing()
    {
        $landing = SelfRegistrationLanding::firstOrCreate([], [
            'page_name' => 'WiFi Self Registration',
            'slug' => Str::lower(Str::random(8)),
        ]);

        $sms = new SmsService;

        return view('admin.settings.landing', compact('landing'))
            ->with('smsConfigured', $sms->configured());
    }

    public function updateLanding(Request $request)
    {
        $request->validate([
            'page_name' => 'required|string|max:191',
            'support_phone' => 'nullable|string|max:20',
            'guide_text' => 'nullable|string',
            'guide_video_url' => 'nullable|url|max:255',
            'require_otp' => 'boolean',
            'status' => 'boolean',
            'logo' => 'nullable|image|mimes:jpeg,png,webp,svg|max:2048',
            'sms_provider_url' => 'nullable|url|max:255',
            'sms_provider_api_key' => 'nullable|string|max:255',
            'sms_sender_id' => 'nullable|string|max:255',
        ]);

        $landing = SelfRegistrationLanding::firstOrCreate([], [
            'page_name' => $request->page_name,
            'slug' => Str::lower(Str::random(8)),
        ]);

        if ($request->hasFile('logo')) {
            if ($landing->logo_path) {
                Storage::disk('public')->delete($landing->logo_path);
            }

            $landing->logo_path = $request->file('logo')->store('landings', 'public');
        }

        if ($request->boolean('regenerate_slug')) {
            $landing->slug = Str::lower(Str::random(8));
        }

        $landing->fill([
            'page_name' => $request->page_name,
            'support_phone' => $request->support_phone,
            'guide_text' => $request->guide_text,
            'guide_video_url' => $request->guide_video_url,
            'require_otp' => $request->boolean('require_otp'),
            'status' => $request->boolean('status'),
        ])->save();

        Setting::set('sms_provider_url', $request->sms_provider_url, 'sms');
        Setting::set('sms_provider_api_key', $request->sms_provider_api_key, 'sms');
        Setting::set('sms_sender_id', $request->sms_sender_id, 'sms');

        return redirect()->route('admin.settings.landing')
            ->with('success', 'Self registration page saved successfully');
    }

    public function macUnlock()
    {
        $settings = Setting::getGroup('mac_unlock');

        $logs = MacUnlockLog::with(['client', 'router'])
            ->latest()
            ->limit(100)
            ->get();

        return view('admin.settings.mac-unlock', compact('settings', 'logs'));
    }

    public function updateMacUnlock(Request $request)
    {
        $request->validate([
            'mac_unlock_enabled' => 'boolean',
            'mac_unlock_require_otp' => 'boolean',
            'mac_unlock_max_per_day' => 'required|integer|min:1|max:100',
            'mac_unlock_rate_limit_per_minute' => 'required|integer|min:1|max:20',
            'mac_unlock_audit_enabled' => 'boolean',
        ]);

        $fields = [
            'mac_unlock_enabled' => $request->boolean('mac_unlock_enabled'),
            'mac_unlock_require_otp' => $request->boolean('mac_unlock_require_otp'),
            'mac_unlock_max_per_day' => $request->integer('mac_unlock_max_per_day'),
            'mac_unlock_rate_limit_per_minute' => $request->integer('mac_unlock_rate_limit_per_minute'),
            'mac_unlock_audit_enabled' => $request->boolean('mac_unlock_audit_enabled'),
        ];

        foreach ($fields as $key => $value) {
            Setting::set($key, $value, 'mac_unlock');
        }

        return redirect()->route('admin.settings.macUnlock')
            ->with('success', 'Device change settings saved successfully');
    }

    public function ai(AiIntelligenceService $intelligence, LlmClient $llm, AiSettings $aiSettings)
    {
        $thresholds = $intelligence->availableThresholds();

        // Non-secret provider details are editable here. The API key and the
        // machine-facing API token are not: they stay in the environment so no
        // credential is ever written to the database or rendered into a form.
        $provider = [
            'configured' => $llm->isConfigured(),
            'local_endpoint' => $llm->isLocalEndpoint(),
            'name' => $aiSettings->provider(),
            'model' => $aiSettings->model(),
            'base_url' => $aiSettings->baseUrl(),
            'assistant_enabled' => $aiSettings->assistantEnabled(),
            'max_tokens' => $aiSettings->maxTokens(),
            'timeout' => $aiSettings->timeout(),
            'api_key_set' => $aiSettings->apiKey() !== '',
            'api_token_set' => $aiSettings->apiToken() !== '',
            'limits' => $aiSettings->contextLimits(),
        ];

        return view('admin.settings.ai', compact('thresholds', 'provider'));
    }

    public function updateAi(Request $request, AiIntelligenceService $intelligence)
    {
        $rules = [
            'provider' => ['required', 'string', 'max:64'],
            'model' => ['required', 'string', 'max:191'],
            'base_url' => ['required', 'url', 'max:255'],
            'assistant_enabled' => ['nullable', 'boolean'],
            'max_tokens' => ['required', 'integer', 'min:1', 'max:200000'],
            'timeout' => ['required', 'integer', 'min:1', 'max:600'],
            'max_clients_in_context' => ['required', 'integer', 'min:1', 'max:1000'],
            'max_routers_in_context' => ['required', 'integer', 'min:1', 'max:1000'],
            'max_alerts_in_context' => ['required', 'integer', 'min:1', 'max:1000'],
        ];

        foreach (array_keys($intelligence->availableThresholds()) as $key) {
            $rules['thresholds.'.$key] = ['required', 'integer', 'min:1', 'max:100000'];
        }

        $validated = $request->validate($rules);

        foreach ($validated['thresholds'] as $key => $value) {
            Setting::set('ai_'.$key, $value, 'ai');
        }

        foreach (array_keys(AiSettings::EDITABLE) as $key) {
            $value = match ($key) {
                // An unchecked box is omitted from the request entirely rather
                // than sent as false, so it cannot be read back off $validated.
                'assistant_enabled' => $request->boolean($key),
                // A trailing slash would double up when the chat path is appended.
                'base_url' => rtrim((string) $validated[$key], '/'),
                default => $validated[$key],
            };

            Setting::set('ai_'.$key, $value, 'ai');
        }

        return redirect()->route('admin.settings.ai')
            ->with('success', 'AI settings saved successfully');
    }
}
