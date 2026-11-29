<?php

namespace App\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;

/**
 * Peta peran untuk fitur Advisor, satu tempat agar route, menu, komponen, sinkron, dan tes konsisten.
 */
final class AdvisorAccess
{
    /**
     * Peran yang diperlakukan sebagai mahasiswa: dasbor studi, rencana studi, portofolio, early
     * warning, prediksi risiko, dan rekomendasi. Pengurus organisasi adalah mahasiswa
     * (keputusan ketua dev, 29 Nov 2026, A-2).
     */
    public const MAHASISWA = [Role::MAHASISWA, Role::PENGURUS_ORGANISASI];

    /** @param  list<string>  $roles */
    public static function middleware(array $roles): string
    {
        return 'role:'.implode(',', $roles);
    }

    public static function isStudent(?User $user): bool
    {
        return $user !== null && $user->hasRole(...self::MAHASISWA);
    }
}
