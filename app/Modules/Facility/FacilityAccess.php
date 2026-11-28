<?php

namespace App\Modules\Facility;

use App\Core\Models\Role;

/**
 * Peta peran untuk fitur Facility, satu tempat agar route, menu, dan tes konsisten.
 */
final class FacilityAccess
{
    /** Pengguna kampus yang boleh mencari dan membooking ruang (FAC-UC-01 s.d. 04). */
    public const PEMESAN = [Role::MAHASISWA, Role::DOSEN, Role::PENGURUS_ORGANISASI];

    /** Admin unit pemilik ruang (FAC-UC-07, 09, 15). */
    public const ADMIN = [Role::ADMIN_FASILITAS];

    /** Semua peran yang punya halaman di Facility. */
    public const ALL = [
        Role::MAHASISWA,
        Role::DOSEN,
        Role::PENGURUS_ORGANISASI,
        Role::ADMIN_FASILITAS,
        Role::PETUGAS_KEAMANAN,
        Role::PETUGAS_PEMELIHARAAN,
        Role::PIMPINAN,
    ];

    /** @param  list<string>  $roles */
    public static function middleware(array $roles): string
    {
        return 'role:'.implode(',', $roles);
    }
}
