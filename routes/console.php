<?php

use App\Services\Platform\BillingCycleService;
use App\Services\Platform\DomainCheckService;
use App\Services\Platform\MediaCopyService;
use App\Services\Platform\StorageSetupService;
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

// Before switching FILESYSTEM_DISK (e.g. public → s3): copy the stores' images over
Artisan::command('lavirax:copy-media {from=public} {to=s3}', function (MediaCopyService $media, string $from, string $to) {
    $counts = $media->copy($from, $to, fn ($path) => $this->line("  {$path}"));
    $this->info("Copied {$counts['copied']} file(s), {$counts['skipped']} already there.");
})->purpose('Copy store images from one disk to another');

// S3 bucket for store images (local SeaweedFS starts empty)
Artisan::command('lavirax:storage-setup', function (StorageSetupService $storage) {
    $this->info($storage->ensureBucket());
})->purpose('Create the S3 bucket for store images if it is missing');
