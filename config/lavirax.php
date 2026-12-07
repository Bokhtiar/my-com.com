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

    // Days a new store can use everything before a plan is needed
    'trial_days' => 14,

    // Subdomains a store can never take
    'reserved_subdomains' => [
        'www', 'app', 'admin', 'platform', 'api', 'mail', 'smtp', 'ftp', 'cdn', 'static',
        'assets', 'help', 'support', 'docs', 'blog', 'status', 'billing', 'dashboard', 'lavirax',
    ],
];
