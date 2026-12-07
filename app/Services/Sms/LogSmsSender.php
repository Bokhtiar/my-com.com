<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/** Local / no gateway yet: the message goes to storage/logs instead of a phone */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::channel(config('services.sms.log_channel'))->info("SMS to {$phone}: {$message}");
    }
}
