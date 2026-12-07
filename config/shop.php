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

    // Empty = not shown. Each store fills its own in Admin → Settings
    'contact' => [
        'phone' => env('SHOP_PHONE'),
        'email' => env('SHOP_EMAIL'),
        'address' => env('SHOP_ADDRESS'),
    ],

    // Empty = link hidden in the footer
    'social' => [
        'facebook' => env('SHOP_FACEBOOK'),
        'instagram' => env('SHOP_INSTAGRAM'),
        'youtube' => env('SHOP_YOUTUBE'),
    ],
];
