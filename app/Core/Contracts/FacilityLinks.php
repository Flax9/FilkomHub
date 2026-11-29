<?php

namespace App\Core\Contracts;

/**
 * Tautan langsung ke formulir Facility yang dipanggil modul Portal (FAC-F-20, POR-F-38, FAC-AC-02.7).
 *
 * Dipakai helpdesk Portal: kategori "Peminjaman ruang atau gedung" dan "Kerusakan fasilitas"
 * diarahkan ke formulir Facility dengan ruang terisi bila diketahui, tanpa membuat tiket helpdesk.
 * Pengguna yang belum masuk diarahkan ke halaman masuk dulu, lalu kembali ke formulir.
 *
 * Implementasi: App\Modules\Facility\Services\FacilityLinkProvider.
 */
interface FacilityLinks
{
    /** Asal yang menampilkan banner "Diarahkan dari helpdesk" di formulir Facility. */
    public const SOURCE_HELPDESK = 'helpdesk';

    /**
     * Formulir booking. Tanpa kode ruang, pengguna dibawa ke pencarian ruang (langkah 1 booking).
     *
     * @param  string|null  $roomCode  kode ruang FILKOM, mis. "F2.3"
     * @param  string|null  $source  asal tautan, mis. self::SOURCE_HELPDESK
     */
    public function bookingForm(?string $roomCode = null, ?string $source = null): string;

    /** Formulir laporan kerusakan, dengan ruang terisi bila diketahui. */
    public function damageReportForm(?string $roomCode = null, ?string $source = null): string;
}
