<?php

namespace App\Notifications\Admin;

use App\Models\Store;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Trial/plan reminders, payment received/rejected, store suspended — to store owners (bell + email).
 */
class BillingNotification extends Notification
{
    public function __construct(public Store $store, public string $title, public string $message) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'billing',
            'title' => $this->title,
            'message' => $this->message,
            'store_id' => $this->store->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->store->name}: {$this->title}")
            ->greeting($this->title)
            ->line($this->message)
            ->action('Open billing', $this->store->url('admin/billing'));
    }
}
