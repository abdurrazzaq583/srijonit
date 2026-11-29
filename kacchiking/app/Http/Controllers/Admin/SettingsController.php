<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => Setting::allCached(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_phone' => ['required', 'string', 'max:40'],
            'shop_whatsapp' => ['nullable', 'string', 'max:40'],
            'shop_email' => ['required', 'email', 'max:150'],
            'shop_address' => ['required', 'string', 'max:300'],
            'open_time' => ['nullable', 'string', 'max:20'],
            'close_time' => ['nullable', 'string', 'max:20'],
            'announcement_text' => ['nullable', 'string', 'max:300'],
            'footer_about' => ['nullable', 'string', 'max:600'],
            'delivery_fee_inside' => ['required', 'numeric', 'min:0', 'max:9999'],
            'delivery_fee_outside' => ['required', 'numeric', 'min:0', 'max:9999'],
            'free_delivery_min' => ['required', 'numeric', 'min:0', 'max:999999'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:99999'],
            'bkash_number' => ['nullable', 'string', 'max:40'],
            'bkash_type' => ['nullable', 'string', 'max:40'],
            'bkash_enabled' => ['nullable', 'boolean'],
            'facebook_url' => ['nullable', 'url', 'max:300'],
            'instagram_url' => ['nullable', 'url', 'max:300'],
            'youtube_url' => ['nullable', 'url', 'max:300'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value, 'general');
        }

        Setting::put('bkash_enabled', $request->boolean('bkash_enabled') ? '1' : '0', 'payment');

        $this->syncEnv($data);

        return back()->with('success', 'Settings saved.');
    }

    public function banners(): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::query()->ordered()->paginate(10),
        ]);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:400'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'button_link' => ['nullable', 'string', 'max:300'],
            'theme' => ['nullable', 'in:brand,dark,haldi'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'mobile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        foreach (['image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('banners', 'public');
            }
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        Banner::create($data);

        return back()->with('success', 'Banner added.');
    }

    public function updateBanner(Request $request, Banner $banner): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:400'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'button_link' => ['nullable', 'string', 'max:300'],
            'theme' => ['nullable', 'in:brand,dark,haldi'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'mobile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        foreach (['image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($banner->{$field}) {
                    Storage::disk('public')->delete($banner->{$field});
                }

                $data[$field] = $request->file($field)->store('banners', 'public');
            }
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        $banner->update($data);

        return back()->with('success', 'Banner updated.');
    }

    public function destroyBanner(Banner $banner): RedirectResponse
    {
        foreach (['image', 'mobile_image'] as $field) {
            if ($banner->{$field}) {
                Storage::disk('public')->delete($banner->{$field});
            }
        }

        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    private function syncEnv(array $data): void
    {
        $map = [
            'shop_name' => 'SHOP_NAME',
            'shop_phone' => 'SHOP_PHONE',
            'shop_whatsapp' => 'SHOP_WHATSAPP',
            'shop_email' => 'SHOP_EMAIL',
            'shop_address' => 'SHOP_ADDRESS',
            'open_time' => 'SHOP_OPEN_TIME',
            'close_time' => 'SHOP_CLOSE_TIME',
            'delivery_fee_inside' => 'DELIVERY_FEE_INSIDE',
            'delivery_fee_outside' => 'DELIVERY_FEE_OUTSIDE',
            'free_delivery_min' => 'FREE_DELIVERY_MIN',
            'min_order' => 'MIN_ORDER',
            'bkash_number' => 'BKASH_NUMBER',
            'bkash_type' => 'BKASH_TYPE',
            'facebook_url' => 'FACEBOOK_URL',
            'instagram_url' => 'INSTAGRAM_URL',
            'youtube_url' => 'YOUTUBE_URL',
        ];

        $envPath = base_path('.env');

        if (! is_writable($envPath)) {
            return;
        }

        $contents = (string) file_get_contents($envPath);

        foreach ($map as $key => $envKey) {
            if (! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
                continue;
            }

            $value = Str::contains((string) $data[$key], ' ') ? '"'.$data[$key].'"' : $data[$key];
            $line = $envKey.'='.$value;

            $contents = preg_match('/^'.preg_quote($envKey, '/').'=.*$/m', $contents)
                ? preg_replace('/^'.preg_quote($envKey, '/').'=.*$/m', $line, $contents)
                : rtrim($contents, "\n")."\n".$line."\n";
        }

        file_put_contents($envPath, $contents);
    }
}