<?php

namespace App\Core\Contracts\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Permintaan notifikasi lintas modul.
 *
 * Pengirim: Facility (FAC) dan Advisor (ADV). Pendengar: Portal (POR), yang menyimpannya ke
 * portal.notifications dan menampilkannya di pusat notifikasi.
 *
 * Kirim setelah transaksi bisnis berhasil, misalnya:
 *   NotificationRequested::dispatch($userId, 'facility', 'Booking disetujui', '...', route(...));
 */
final class NotificationRequested
{
    use Dispatchable;

    public const SOURCES = ['facility', 'advisor', 'portal'];

    public function __construct(
        public readonly int $user_id,       // penerima (core.users.id)
        public readonly string $source_module, // 'facility' | 'advisor' | 'portal'
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $url = null, // tautan tujuan (deep link), opsional
    ) {}
}
