<?php

namespace App\Mail\Admin;

use App\Models\Store;
use App\Models\StoreInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StaffInvitationMail extends Mailable
{
    public function __construct(
        public Store $store,
        public StoreInvitation $invitation,
        public string $link,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You're invited to join {$this->store->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-invitation');
    }
}
