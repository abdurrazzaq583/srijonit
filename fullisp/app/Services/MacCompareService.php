<?php

namespace App\Services;

/**
 * Compares the MAC saved in billing for a hotspot user with the MAC the router
 * actually saw for the current device, and explains the result in Bangla.
 *
 * The phone never reads its own hardware MAC (Android 10+ only exposes a fake
 * 02:00:00:00:00:00 to ordinary Play apps). The app reads the MAC from the
 * MikroTik hotspot /status page instead — that is the address the hotspot uses
 * for binding, so it is the correct value to compare.
 */
class MacCompareService
{
    public static function normalize(?string $mac): string
    {
        if (! $mac) {
            return '';
        }
        $trimmed = strtoupper(trim($mac));
        $hex = preg_replace('/[^0-9A-F]/', '', $trimmed);

        return $hex && strlen($hex) === 12
            ? implode(':', str_split($hex, 2))
            : $trimmed;
    }

    /** Locally-administered bit set => the phone generated a random MAC. */
    public static function isRandom(string $mac): bool
    {
        $normal = self::normalize($mac);
        if ($normal === '' || ! preg_match('/^[0-9A-F:]{17}$/', $normal)) {
            return false;
        }

        return (hexdec(substr($normal, 0, 2)) & 0x02) !== 0;
    }

    /**
     * @return array{status:string,message:string,old:string,new:string,random:bool}
     */
    public static function compare(?string $bound, ?string $current): array
    {
        $old = self::normalize($bound);
        $new = self::normalize($current);
        $random = $new !== '' && self::isRandom($new);

        if ($new === '') {
            return [
                'status' => 'unknown',
                'message' => 'Current MAC পাওয়া যায়নি — MAC মিলিয়ে দেখা যায়নি।',
                'old' => $old, 'new' => '', 'random' => false,
            ];
        }

        if ($old === '') {
            return [
                'status' => 'no_binding',
                'message' => 'Billing-এ কোনো bind MAC save নেই · Current MAC: '.$new
                    .($random ? ' — এটা random MAC, “Use device MAC” সেট করুন।' : ''),
                'old' => '', 'new' => $new, 'random' => $random,
            ];
        }

        if ($old === $new) {
            return [
                'status' => 'matched',
                'message' => '✅ MAC মিলেছে ('.$new.') — bind MAC বদলায়নি।'
                    .($random ? ' তবে এটা random MAC; Forget/Reset-এ বদলে যেতে পারে।' : ''),
                'old' => $old, 'new' => $new, 'random' => $random,
            ];
        }

        return [
            'status' => 'changed',
            'message' => '🔴 MAC বদলে গেছে — আগে: '.$old.' · এখন: '.$new
                .' (bind MAC মিলছে না)।'
                .($random ? ' Current MAC টা random — “Use device MAC” সেট করুন।' : ''),
            'old' => $old, 'new' => $new, 'random' => $random,
        ];
    }
}
