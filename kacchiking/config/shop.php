<?php

return [
    'name' => env('SHOP_NAME', 'Kacchi King'),

    'phone' => env('SHOP_PHONE', '01700-000000'),

    'whatsapp' => env('SHOP_WHATSAPP', '8801700000000'),

    'email' => env('SHOP_EMAIL', 'order@kacchiking.com'),

    'address' => env('SHOP_ADDRESS', 'Shop 12, Kacchi Bazar, Dhaka 1205, Bangladesh'),

    'currency' => env('SHOP_CURRENCY', '৳'),

    'delivery_fee_inside' => (float) env('DELIVERY_FEE_INSIDE', 60),

    'delivery_fee_outside' => (float) env('DELIVERY_FEE_OUTSIDE', 120),

    'free_delivery_min' => (float) env('FREE_DELIVERY_MIN', 1500),

    'min_order' => (float) env('MIN_ORDER', 200),

    'order_prefix' => env('ORDER_PREFIX', 'KK'),

    'inside_zones' => array_filter(array_map('trim', explode(',', (string) env(
        'INSIDE_ZONES',
        'Mirpur,Dhanmondi,Mohammadpur,Shyamoli,Mirpur DOHS,Kalshi,Ashkonia'
    )))),

    'outside_zones' => array_filter(array_map('trim', explode(',', (string) env(
        'OUTSIDE_ZONES',
        'Uttara,Gazipur,Banani,Gulshan,Bashundhara,Baridhara,Narayanganj,Savar,Purbachal'
    )))),

    'delivery_time_inside' => env('DELIVERY_TIME_INSIDE', '25-35 min'),

    'delivery_time_outside' => env('DELIVERY_TIME_OUTSIDE', '40-60 min'),

    'social' => [
        'facebook' => env('FACEBOOK_URL', 'https://facebook.com/kacchiking'),
        'instagram' => env('INSTAGRAM_URL', 'https://instagram.com/kacchiking'),
        'youtube' => env('YOUTUBE_URL', 'https://youtube.com/@kacchiking'),
    ],

    'bkash' => [
        'enabled' => filter_var(env('BKASH_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'number' => env('BKASH_NUMBER', '01700-000000'),
        'type' => env('BKASH_TYPE', 'Personal'),
    ],
];