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

    /** Semua kode peran yang valid, urut tampil. */
    public const ALL = [
        self::MAHASISWA,
        self::DOSEN,
        self::ADMIN_FASILITAS,
        self::ADMIN_PORTAL,
    ];

    protected $table = 'core.roles';

    protected $fillable = ['code', 'name'];
}
