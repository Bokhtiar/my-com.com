<?php

return [
    'name' => env('APP_NAME', 'My Ecom'),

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

    'social' => [
        'facebook' => env('SHOP_FACEBOOK', '#'),
        'instagram' => env('SHOP_INSTAGRAM', '#'),
        'youtube' => env('SHOP_YOUTUBE', '#'),
    ],
];
