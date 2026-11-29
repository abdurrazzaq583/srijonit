<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money(float|int|string|null $amount, bool $decimals = false): string
    {
        $currency = config('shop.currency', '৳');
        $value = (float) ($amount ?? 0);

        return $currency . number_format($value, $decimals ? 2 : 0);
    }
}

if (! function_exists('taka')) {
    function taka(float|int|string|null $amount): string
    {
        return (float) ($amount ?? 0) > 0 ? number_format((float) $amount, 0) : '0';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        $value = Setting::get($key);

        return ($value === null || $value === '') ? $default : $value;
    }
}

if (! function_exists('stars')) {
    function stars(float $rating): string
    {
        return number_format($rating, 1);
    }
}

if (! function_exists('bd_phone')) {
    function bd_phone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        $digits = ltrim($digits, '880');

        if (strlen($digits) === 10) {
            return '+880'.$digits;
        }

        return $phone ?: '';
    }
}