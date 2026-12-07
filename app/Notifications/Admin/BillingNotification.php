<?php

namespace App\Notifications\Admin;

use App\Models\Store;

/**
 * Trial/plan reminders, payment received/rejected, store suspended — to store owners (bell + email).
 */
class BillingNotification extends StoreNotification
{
    public function __construct(Store $store, string $title, string $message)
    {
        parent::__construct($store, 'billing', $title, $message, 'admin/billing');
    }
}
