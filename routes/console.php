<?php

use App\Services\Platform\BillingCycleService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Trial/plan reminders, "Payment due" and suspending unpaid stores (App\Services\Platform\BillingCycleService)
Artisan::command('lavirax:billing', function (BillingCycleService $billing) {
    $counts = $billing->run();
    $this->info("Reminded {$counts['reminded']}, payment due {$counts['past_due']}, suspended {$counts['suspended']}.");
})->purpose('Check trials and plans: reminders, payment due, suspend unpaid stores');

Schedule::command('lavirax:billing')->dailyAt('09:00')->withoutOverlapping();
