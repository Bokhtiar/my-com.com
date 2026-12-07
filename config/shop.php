<?php

return [
    // Replaced by the current store's name on store pages (ResolveStore)
    'name' => env('PLATFORM_NAME', 'Lavirax'),

    // Short line about the shop (footer, meta description)
    'tagline' => 'Quality products, fair prices, delivered to your door across Bangladesh.',

    'currency_symbol' => '৳',

    // Delivery charge in BDT (change in .env)
    'delivery_charge' => [
        'inside_dhaka' => (int) env('DELIVERY_INSIDE_DHAKA', 60),
        'outside_dhaka' => (int) env('DELIVERY_OUTSIDE_DHAKA', 120),
    ],

    'contact' => [
        'phone' => env('SHOP_PHONE', '+880 1700-000000'),
        'email' => env('SHOP_EMAIL', 'support@myecom.test'),
        'address' => env('SHOP_ADDRESS', 'Dhaka, Bangladesh'),
    ],

    // Empty = link hidden in the footer
    'social' => [
        'facebook' => env('SHOP_FACEBOOK'),
        'instagram' => env('SHOP_INSTAGRAM'),
        'youtube' => env('SHOP_YOUTUBE'),
    ],
];
