<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Per-content permission switches for the PPPoE self-care mobile app.
 *
 * Every visible block of the reference app (header, cards, tiles,
 * subscription rows, traffic panel, router panel, bottom nav items) has its
 * own toggle here, so the ISP can hide any single piece of content from the
 * client app. Content values (notice, support phone) live in the same group.
 */
class SelfCareSettings
{
    public const GROUP = 'selfcare';

    /**
     * Toggle key (after the selfcare_ prefix) => default value when the ISP
     * has never saved the settings screen.
     *
     * @var array<string, string>
     */
    public const TOGGLES = [
        // App header
        'show_brand' => '1',
        'show_user_info' => '1',
        'show_avatar' => '1',
        'show_password' => '1',
        // Quick action cards
        'show_recharge' => '1',
        'show_days_left' => '1',
        // Category tiles
        'show_packages' => '1',
        'show_news' => '1',
        'show_history' => '1',
        'show_ticket' => '1',
        // Subscription details card
        'show_subscription' => '1',
        'show_status' => '1',
        'show_package_row' => '1',
        'show_change_package' => '1',
        'show_balance_row' => '1',
        'show_pay_now' => '1',
        'show_expiry_row' => '1',
        'show_extend' => '1',
        // Traffic overview card
        'show_traffic' => '1',
        'show_traffic_stats' => '1',
        'show_traffic_chart' => '1',
        'show_traffic_live' => '1',
        // Router connectivity card
        'show_router' => '1',
        'show_ping' => '1',
        // Bottom navigation
        'show_nav' => '1',
        'show_nav_servers' => '1',
        'show_nav_support' => '1',
        'show_nav_history' => '1',
    ];

    /** @var array<string, bool>|null */
    private static ?array $flags = null;

    public static function enabled(): bool
    {
        return filter_var(Setting::get('selfcare_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * All content toggles, keyed by flag name (e.g. flags()['show_news']).
     *
     * @return array<string, bool>
     */
    public static function flags(): array
    {
        if (self::$flags !== null) {
            return self::$flags;
        }

        $stored = Setting::getGroup(self::GROUP);

        self::$flags = [];

        foreach (self::TOGGLES as $key => $default) {
            $value = $stored['selfcare_'.$key] ?? $default;
            self::$flags[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return self::$flags;
    }

    public static function flag(string $key): bool
    {
        return self::flags()[$key] ?? false;
    }

    public static function noticeTitle(): string
    {
        return Setting::get('selfcare_notice_title') ?: 'নোটিশ ও বার্তা';
    }

    public static function noticeBody(): string
    {
        return Setting::get('selfcare_notice_body')
            ?: 'সম্মানিত গ্রাহক, আপনার ইন্টারনেট সেবা চলমান আছে। বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন।';
    }

    public static function supportPhone(): string
    {
        return Setting::get('selfcare_support_phone')
            ?: Setting::get('support_phone', '');
    }

    /**
     * @return array<int, array{key: string, label: string, group: string, hint: string}>
     */
    public static function toggleSchema(): array
    {
        return [
            ['key' => 'show_brand', 'label' => 'ISP Branding (logo, name, tagline, address)', 'group' => 'App Header', 'hint' => 'Left side of the app header'],
            ['key' => 'show_user_info', 'label' => 'Customer info (name, ID, username)', 'group' => 'App Header', 'hint' => 'Right side of the app header'],
            ['key' => 'show_avatar', 'label' => 'Customer avatar', 'group' => 'App Header', 'hint' => 'Profile picture beside the name'],
            ['key' => 'show_password', 'label' => 'WiFi / PPPoE password bar', 'group' => 'App Header', 'hint' => 'Show / hide reveal bar with the PPPoE password'],
            ['key' => 'show_recharge', 'label' => 'Recharge / Pay card', 'group' => 'Quick Cards', 'hint' => 'Opens payment gateway picker'],
            ['key' => 'show_days_left', 'label' => 'Days Left card', 'group' => 'Quick Cards', 'hint' => 'Countdown to expiry + extend modal'],
            ['key' => 'show_packages', 'label' => 'Internet Packages tile', 'group' => 'Category Tiles', 'hint' => 'Package list modal'],
            ['key' => 'show_news', 'label' => 'News & Event tile', 'group' => 'Category Tiles', 'hint' => 'Admin maintained notice modal'],
            ['key' => 'show_history', 'label' => 'Payment History tile', 'group' => 'Category Tiles', 'hint' => 'Paid invoice history modal'],
            ['key' => 'show_ticket', 'label' => 'Support & Ticket tile', 'group' => 'Category Tiles', 'hint' => 'Create ticket modal'],
            ['key' => 'show_subscription', 'label' => 'Subscription Details card', 'group' => 'Subscription', 'hint' => 'Whole subscription card'],
            ['key' => 'show_status', 'label' => 'Status badge (Active / Expired)', 'group' => 'Subscription', 'hint' => 'Badge in the card header'],
            ['key' => 'show_package_row', 'label' => 'Package row', 'group' => 'Subscription', 'hint' => 'Current package name'],
            ['key' => 'show_change_package', 'label' => 'Change Package button', 'group' => 'Subscription', 'hint' => 'Sends a package change request'],
            ['key' => 'show_balance_row', 'label' => 'Balance & Due row', 'group' => 'Subscription', 'hint' => 'Balance and due amount'],
            ['key' => 'show_pay_now', 'label' => 'Pay Now button', 'group' => 'Subscription', 'hint' => 'Pays the current bill via gateway'],
            ['key' => 'show_expiry_row', 'label' => 'Expiry Date row', 'group' => 'Subscription', 'hint' => 'Next expiry date'],
            ['key' => 'show_extend', 'label' => 'Extend Time button', 'group' => 'Subscription', 'hint' => 'Sends a grace period request'],
            ['key' => 'show_traffic', 'label' => 'Traffic Overview card', 'group' => 'Traffic', 'hint' => 'Whole traffic card'],
            ['key' => 'show_traffic_stats', 'label' => 'Upload / Uptime / Download stats', 'group' => 'Traffic', 'hint' => 'Top row of the traffic card'],
            ['key' => 'show_traffic_chart', 'label' => 'Traffic chart', 'group' => 'Traffic', 'hint' => 'Impulse chart of recent usage'],
            ['key' => 'show_traffic_live', 'label' => 'Live speed footer', 'group' => 'Traffic', 'hint' => 'Current download / upload speed'],
            ['key' => 'show_router', 'label' => 'Router Connectivity card', 'group' => 'Router', 'hint' => 'Gateway IP, client IP, status'],
            ['key' => 'show_ping', 'label' => 'Ping test', 'group' => 'Router', 'hint' => 'Latency measurement button'],
            ['key' => 'show_nav', 'label' => 'Bottom navigation bar', 'group' => 'Bottom Nav', 'hint' => 'Whole bottom bar'],
            ['key' => 'show_nav_servers', 'label' => 'Nav: Servers', 'group' => 'Bottom Nav', 'hint' => 'Opens package list'],
            ['key' => 'show_nav_support', 'label' => 'Nav: Support', 'group' => 'Bottom Nav', 'hint' => 'Opens ticket modal'],
            ['key' => 'show_nav_history', 'label' => 'Nav: History', 'group' => 'Bottom Nav', 'hint' => 'Opens payment history'],
        ];
    }

    public static function reset(): void
    {
        self::$flags = null;
    }
}
