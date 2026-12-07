<?php

namespace App\Services\Customer;

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Str;

class NewsletterService
{
    /** Returns false if the email was already subscribed */
    public function subscribe(string $email): bool
    {
        $subscriber = NewsletterSubscriber::firstOrCreate(['email' => Str::lower(trim($email))]);

        return $subscriber->wasRecentlyCreated;
    }
}
