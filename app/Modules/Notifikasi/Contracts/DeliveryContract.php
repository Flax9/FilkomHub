<?php

namespace App\Modules\Notifikasi\Contracts;

/**
 * Pengiriman pesan per kanal (Bagian E §3.2). Dipanggil oleh Portal setelah
 * notifikasi tersimpan di kotak masuk. Pengiriman berjalan di antrean Redis,
 * status dicatat (antre, terkirim, gagal), dan diulang hingga 3 kali.
 */
interface DeliveryContract
{
    /** @return int ID baris notifikasi.deliveries */
    public function queueEmail(DeliveryRequest $request): int;
}
