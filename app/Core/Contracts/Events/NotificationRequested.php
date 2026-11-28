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
 *
 * Field opsional (ditambahkan tanpa mengubah pemanggil lama):
 * - level: 'info' (bawaan) atau 'penting'. Notifikasi penting selalu dikirim ke aplikasi dan
 *   email (POR-F-16), misalnya booking ditolak atau early warning akademik.
 * - idempotency_key: kunci unik event (mis. "advisor:early-warning:42:2026-ganjil"). Event
 *   dengan kunci yang sama tidak boleh menghasilkan notifikasi ganda (PLT-NF-10, POR-F-14).
 */
final class NotificationRequested
{
    use Dispatchable;

    public const SOURCES = ['facility', 'advisor', 'portal'];

    public const LEVEL_INFO = 'info';

    public const LEVEL_PENTING = 'penting';

    public const LEVELS = [self::LEVEL_INFO, self::LEVEL_PENTING];

    public function __construct(
        public readonly int $user_id,       // penerima (core.users.id)
        public readonly string $source_module, // 'facility' | 'advisor' | 'portal'
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $url = null, // tautan tujuan (deep link), opsional
        public readonly string $level = self::LEVEL_INFO,
        public readonly ?string $idempotency_key = null,
    ) {}
}
