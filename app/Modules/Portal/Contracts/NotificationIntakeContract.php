<?php

namespace App\Modules\Portal\Contracts;

/**
 * Penerima semua event notifikasi dari Facility dan Advisor (Bagian D, Alur event).
 * Panggil SETELAH transaksi bisnis modul sumber selesai (commit).
 * Pesan dengan kunci idempotensi yang sama hanya disimpan sekali.
 */
interface NotificationIntakeContract
{
    /** @return bool true bila pesan baru disimpan, false bila duplikat (diabaikan). */
    public function submit(NotificationMessage $message): bool;
}
