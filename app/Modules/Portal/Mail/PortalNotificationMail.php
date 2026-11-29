<?php

namespace App\Modules\Portal\Mail;

use App\Modules\Portal\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PortalNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Notification $notification) {}

    public function envelope(): Envelope
    {
        $prefix = $this->notification->level === Notification::LEVEL_PENTING ? '[Penting] ' : '';

        return new Envelope(
            subject: $prefix.$this->notification->title.' — FilkomHub',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'portal::mail.notification',
        );
    }
}
