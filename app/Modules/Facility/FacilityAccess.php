<?php

namespace App\Modules\Facility;

use App\Core\Models\Role;
use App\Modules\Facility\Services\AuditLogger;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Peta peran untuk fitur Facility, satu tempat agar route, menu, dan tes konsisten.
 */
final class FacilityAccess
{
    /**
     * Pengguna kampus yang boleh mencari dan membooking ruang (FAC-UC-01 s.d. 04).
     * Staf ULT dan Staf Akademik (peran dari modul Advisor) diperlakukan seperti dosen
     * (keputusan ketua dev, 29 Nov 2026, KD-12).
     */
    public const PEMESAN = [Role::MAHASISWA, Role::DOSEN, Role::PENGURUS_ORGANISASI, Role::STAF_ULT, Role::STAF_AKADEMIK];

    /** Petugas keamanan: verifikasi booking sah per ruang (FAC-UC-12). */
    public const KEAMANAN = [Role::PETUGAS_KEAMANAN];

    /** Petugas pemeliharaan: menangani laporan kerusakan semua unit (FAC-UC-14). */
    public const PEMELIHARAAN = [Role::PETUGAS_PEMELIHARAAN];

    /** Pelapor kerusakan (FAC-UC-13): semua peran Facility kecuali pimpinan. */
    public const PELAPOR = [
        Role::MAHASISWA,
        Role::DOSEN,
        Role::PENGURUS_ORGANISASI,
        Role::ADMIN_FASILITAS,
        Role::PETUGAS_KEAMANAN,
        Role::PETUGAS_PEMELIHARAAN,
        Role::STAF_ULT,
        Role::STAF_AKADEMIK,
    ];

    /** Laporan utilisasi (FAC-UC-16, 17): admin unit dan pimpinan fakultas. */
    public const LAPORAN = [Role::ADMIN_FASILITAS, Role::PIMPINAN];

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
        Role::STAF_ULT,
        Role::STAF_AKADEMIK,
    ];

    /** @param  list<string>  $roles */
    public static function middleware(array $roles): string
    {
        return 'role:'.implode(',', $roles);
    }

    /**
     * Tolak aksi (HTTP 403) dan catat percobaannya (FAC-AC-11.3). Dipakai komponen Livewire, karena
     * permintaan aksi Livewire tidak melewati middleware route Facility.
     *
     * @throws HttpException
     */
    public static function deny(string $objectType, int|string|null $objectId): never
    {
        app(AuditLogger::class)->log(auth()->id(), 'access.denied', $objectType, $objectId, null, ['role' => auth()->user()?->role]);

        abort(403);
    }
}
