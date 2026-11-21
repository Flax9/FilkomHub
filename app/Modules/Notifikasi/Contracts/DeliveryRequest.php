<?php

namespace App\Modules\Notifikasi\Contracts;

/** Permintaan pengiriman satu pesan lewat satu kanal. */
final readonly class DeliveryRequest
{
    public function __construct(
        public int $notificationRef,
        public int $recipientUserId,
        public string $recipientEmail,
        public string $subject,
        public string $body,
        public ?string $link = null,
    ) {}
}
