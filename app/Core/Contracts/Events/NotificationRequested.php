<?php

namespace App\Core\Contracts\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Permintaan notifikasi lintas modul.
 *
 * Pengirim: Facility (FAC) dan Advisor (ADV). Pendengar: Portal (POR), yang menyimpannya ke
 * portal.notifications dan menampilkannya di pusat notifikasi.
 *
 * Kirim setelah transaksi bisnis berhasil (setelah commit), misalnya:
 *   NotificationRequested::dispatch($userId, 'facility', 'Booking disetujui', '...', route(...),
 *       NotificationRequested::LEVEL_PENTING, "facility:booking-approved:{$booking->id}:1");
 *
 * Field opsional (ditambahkan tanpa mengubah pemanggil lama):
 * - level: LEVEL_INFO (bawaan) atau LEVEL_PENTING. Notifikasi penting selalu dikirim ke aplikasi
 *   dan email (POR-F-16), misalnya booking ditolak atau early warning akademik. Pakai konstanta,
 *   bukan string literal (nilainya dibaca Portal: 'Info' / 'Penting').
 * - idempotency_key: berformat <modul>:<event>:<id>:<versi>. Event dengan kunci yang sama hanya
 *   menghasilkan satu notifikasi, sehingga aman dikirim ulang (FAC-AC-03.3, FAC-NF-11, PLT-NF-10,
 *   POR-F-14).
 */
final class NotificationRequested
{
    use Dispatchable;

    public const SOURCES = ['facility', 'advisor', 'portal'];

    public const LEVEL_INFO = 'Info';

    public const LEVEL_PENTING = 'Penting'; // selalu dikirim ke aplikasi dan email

    public const LEVELS = [self::LEVEL_INFO, self::LEVEL_PENTING];

    public function __construct(
        public readonly int $user_id,          // penerima (core.users.id)
        public readonly string $source_module, // 'facility' | 'advisor' | 'portal'
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $url = null,   // tautan tujuan (deep link), opsional
        public readonly string $level = self::LEVEL_INFO,
        public readonly ?string $idempotency_key = null,
    ) {}
}
