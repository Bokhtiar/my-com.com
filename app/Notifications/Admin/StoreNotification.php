<?php

namespace App\Notifications\Admin;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message from Lavirax to a store's owners (bell + email): billing, domain…
 * "type" picks the bell icon and where the notification leads (NotificationService::open).
 * Sent by the queue worker (email can be slow); it uses only the store passed in, never the
 * current request's store, so it works the same from the worker.
 */
class StoreNotification extends Notification implements ShouldQueue
{
    use Queueable;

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
