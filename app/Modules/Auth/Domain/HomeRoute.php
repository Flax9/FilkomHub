<?php

namespace App\Modules\Auth\Domain;

/**
 * Halaman awal setelah login ditentukan oleh peran utama (Bagian F.2):
 * mahasiswa/dosen ke Beranda, Dosen PA ke Mahasiswa bimbingan, admin fasilitas
 * ke Persetujuan booking, petugas unit ke Antrean tiket, penerbit ke Buat
 * pengumuman, Admin Portal ke Triase, Staf Akademik ke Parameter regulasi.
 *
 * Aturan murni: masukan kode peran, keluaran nama rute.
 */
final class HomeRoute
{
    public const DEFAULT = 'portal.beranda';

    /** Urutan pemeriksaan = prioritas. */
    private const RULES = [
        'dosen_pa' => 'advisor.bimbingan',
        'mahasiswa' => 'portal.beranda',
        'dosen' => 'portal.beranda',
        'admin_sarpras' => 'facility.persetujuan',
        'admin_lab' => 'facility.persetujuan',
        'petugas' => 'portal.antrean',
        'penerbit' => 'portal.penerbit',
        'admin_portal' => 'portal.triase',
        'staf_akademik' => 'advisor.regulasi',
    ];

    /** @param  list<string>  $roles */
    public static function for(array $roles): string
    {
        foreach (self::RULES as $role => $route) {
            if (in_array($role, $roles, true)) {
                return $route;
            }
        }

        return self::DEFAULT;
    }
}
