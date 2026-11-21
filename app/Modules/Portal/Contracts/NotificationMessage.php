<?php

namespace App\Modules\Portal\Contracts;

/**
 * Pesan untuk NotificationIntakeContract (POR-F-14): penerima, judul, isi,
 * tingkat, tautan tujuan (deep link), dan kunci idempotensi.
 *
 * Kunci idempotensi disarankan: modul + jenis event + ID objek + versi status,
 * mis. "facility:booking.disetujui:BK-2611-0152:2".
 */
final readonly class NotificationMessage
{
    public function __construct(
        public int $recipientUserId,
        public NotificationSource $source,
        public string $title,
        public string $body,
        public NotificationLevel $level,
        public ?string $link,
        public string $idempotencyKey,
    ) {}
}
