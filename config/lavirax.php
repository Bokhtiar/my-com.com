<?php

$appUrl = parse_url((string) env('APP_URL', 'http://localhost'));

return [
    // Platform (SaaS) name, shown on the main site
    'name' => env('PLATFORM_NAME', 'Lavirax'),

    // Main domain. Stores live on {subdomain}.{domain}; the platform itself on {domain}
    'domain' => env('PLATFORM_DOMAIN', $appUrl['host'] ?? 'localhost'),

    // Used when building store links (e.g. 8001 locally). Empty on a live server
    'scheme' => $appUrl['scheme'] ?? 'http',
    'port' => $appUrl['port'] ?? null,

    // Server IP for an own domain's A record (shown in store settings). Empty locally
    'server_ip' => env('LAVIRAX_SERVER_IP'),

    // Days a new store can use everything before a plan is needed
    'trial_days' => 14,

    // After the trial or a paid period ends, days the shop stays open before it is suspended
    'grace_days' => 7,

    // How long a store can pay for at once
    'billing_months' => [1, 3, 6, 12],

    // Where store owners send plan payments (shown on the invoice). The super admin checks and marks paid
    'payment_methods' => [
        'bkash' => ['label' => 'bKash', 'account' => env('LAVIRAX_BKASH', '01XXXXXXXXX'), 'note' => 'Send Money (personal)'],
        'nagad' => ['label' => 'Nagad', 'account' => env('LAVIRAX_NAGAD', '01XXXXXXXXX'), 'note' => 'Send Money (personal)'],
        'bank' => ['label' => 'Bank transfer', 'account' => env('LAVIRAX_BANK', 'Bank name · A/C name · A/C number · Branch'), 'note' => 'Use the invoice number as reference'],
    ],

    // Subdomains a store can never take
    'reserved_subdomains' => [
        'www', 'app', 'admin', 'platform', 'api', 'mail', 'smtp', 'ftp', 'cdn', 'static',
        'assets', 'help', 'support', 'docs', 'blog', 'status', 'billing', 'dashboard', 'lavirax',
    ],
];
