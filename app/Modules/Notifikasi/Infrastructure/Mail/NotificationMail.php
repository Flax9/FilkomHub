<?php

namespace App\Modules\Notifikasi\Infrastructure\Mail;

use App\Modules\Notifikasi\Contracts\DeliveryRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class NotificationMail extends Mailable
{
    public function __construct(public readonly DeliveryRequest $request) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[FilkomHub] '.$this->request->subject);
    }

    public function content(): Content
    {
        return new Content(text: 'notifikasi::mail.notification-text');
    }
}
