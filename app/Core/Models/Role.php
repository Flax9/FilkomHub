<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Peran pengguna FilkomHub (schema core).
 *
 * Kode peran dipakai middleware `role:` dan kolom core.users.role.
 */
class Role extends Model
{
    public const MAHASISWA = 'mahasiswa';

    public const DOSEN = 'dosen';

    public const ADMIN_FASILITAS = 'admin_fasilitas';

    public const ADMIN_PORTAL = 'admin_portal';

    /** Pengurus LO/LSO: booking ruang kegiatan selalu lewat persetujuan (FAC-F-07). */
    public const PENGURUS_ORGANISASI = 'pengurus_organisasi';

    /** Petugas keamanan: verifikasi booking sah per ruang (FAC-F-12). */
    public const PETUGAS_KEAMANAN = 'petugas_keamanan';

    /** Petugas pemeliharaan: menangani laporan kerusakan (FAC-F-13). */
    public const PETUGAS_PEMELIHARAAN = 'petugas_pemeliharaan';

    /** Pimpinan fakultas: laporan agregat (FAC-F-15, POR). */
    public const PIMPINAN = 'pimpinan';

    /** Staf Unit Layanan Terpadu: memverifikasi dokumen portofolio (ADV-F-08). */
    public const STAF_ULT = 'staf_ult';

    /** Staf Akademik: mengelola parameter regulasi (ADV-F-13). */
    public const STAF_AKADEMIK = 'staf_akademik';

    /** Semua kode peran yang valid, urut tampil. */
    public const ALL = [
        self::MAHASISWA,
        self::DOSEN,
        self::PENGURUS_ORGANISASI,
        self::ADMIN_FASILITAS,
        self::ADMIN_PORTAL,
        self::PETUGAS_KEAMANAN,
        self::PETUGAS_PEMELIHARAAN,
        self::PIMPINAN,
        self::STAF_ULT,
        self::STAF_AKADEMIK,
    ];

    protected $table = 'core.roles';

    protected $fillable = ['code', 'name'];
}
