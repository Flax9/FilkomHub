<?php

namespace App\Modules\Auth\Contracts;

/**
 * Kode peran (Bagian A §3). Satu pengguna dapat memegang beberapa peran,
 * dan peran tertentu terikat pada unit kerja (mis. petugas LAY-01).
 */
enum RoleCode: string
{
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';
    case DosenPa = 'dosen_pa';
    case PengurusLoLso = 'lolso';
    case Penerbit = 'penerbit';
    case Humas = 'humas';
    case PetugasUnit = 'petugas';
    case StafUlt = 'staf_ult';
    case StafAkademik = 'staf_akademik';
    case AdminSarpras = 'admin_sarpras';
    case AdminLab = 'admin_lab';
    case PetugasKeamanan = 'keamanan';
    case PetugasPemeliharaan = 'pemeliharaan';
    case AdminPortal = 'admin_portal';
    case Pimpinan = 'pimpinan';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Dosen => 'Dosen',
            self::DosenPa => 'Dosen PA',
            self::PengurusLoLso => 'Pengurus LO/LSO',
            self::Penerbit => 'Penerbit pengumuman',
            self::Humas => 'Humas',
            self::PetugasUnit => 'Petugas unit layanan',
            self::StafUlt => 'Staf ULT',
            self::StafAkademik => 'Staf Akademik',
            self::AdminSarpras => 'Admin Sarana Prasarana',
            self::AdminLab => 'Admin Laboratorium',
            self::PetugasKeamanan => 'Petugas Keamanan',
            self::PetugasPemeliharaan => 'Petugas Pemeliharaan',
            self::AdminPortal => 'Admin Portal',
            self::Pimpinan => 'Pimpinan Fakultas',
        };
    }
}
