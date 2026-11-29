<?php

namespace App\Support;

use App\Models\Setting;

class BrandTheme
{
    /**
     * The configured brand colour, normalised to a 6 digit hex string.
     */
    public static function color(): string
    {
        return self::normalize(Setting::get('theme_color', '#8b5cf6'));
    }

    /**
     * Readable foreground for a brand colour (white or near black).
     */
    public static function contentColor(?string $hex = null): string
    {
        $hex = self::normalize($hex ?? self::color());

        return self::luminance($hex) > 0.45 ? '#0b1220' : '#ffffff';
    }

    private static function normalize(?string $hex): string
    {
        $hex = trim((string) $hex);

        if ($hex === '') {
            return '#8b5cf6';
        }

        if (! str_starts_with($hex, '#')) {
            $hex = '#'.$hex;
        }

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex) !== 1) {
            return '#8b5cf6';
        }

        if (strlen($hex) === 4) {
            $hex = '#'.implode('', array_map(fn (string $c): string => $c.$c, str_split(substr($hex, 1))));
        }

        return strtolower($hex);
    }

    /**
     * WCAG relative luminance, 0 = black, 1 = white.
     */
    private static function luminance(string $hex): float
    {
        $channels = [
            hexdec(substr($hex, 1, 2)) / 255,
            hexdec(substr($hex, 3, 2)) / 255,
            hexdec(substr($hex, 5, 2)) / 255,
        ];

        $f = fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $f($channels[0]) + 0.7152 * $f($channels[1]) + 0.0722 * $f($channels[2]);
    }
}
