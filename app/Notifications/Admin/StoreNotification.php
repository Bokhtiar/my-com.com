<?php

namespace App\Notifications\Admin;

use App\Models\Store;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message from Lavirax to a store's owners (bell + email): billing, domain…
 * "type" picks the bell icon and where the notification leads (NotificationService::open).
 */
class StoreNotification extends Notification
{
    public function __construct(
        public Store $store,
        public string $type,
        public string $title,
        public string $message,
        public string $path = 'admin',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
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
            ->action('Open', $this->store->url($this->path));
    }
}
