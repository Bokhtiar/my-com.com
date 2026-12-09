<?php

use App\Services\Platform\BillingCycleService;
use App\Services\Platform\DomainCheckService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Trial/plan reminders, "Payment due" and suspending unpaid stores (App\Services\Platform\BillingCycleService)
Artisan::command('lavirax:billing', function (BillingCycleService $billing) {
    $counts = $billing->run();
    $this->info("Reminded {$counts['reminded']}, payment due {$counts['past_due']}, suspended {$counts['suspended']}.");
})->purpose('Check trials and plans: reminders, payment due, suspend unpaid stores');

Schedule::command('lavirax:billing')->dailyAt('09:00')->withoutOverlapping();

// Own domains waiting for DNS: connect them as soon as the TXT record is there
Artisan::command('lavirax:check-domains', function (DomainCheckService $domains) {
    $this->info('Connected '.$domains->checkPending().' domain(s).');
})->purpose('Connect own domains whose DNS records are ready');

Schedule::command('lavirax:check-domains')->everyTenMinutes()->withoutOverlapping();
