<?php

namespace App\Modules\Advisor\Services\Domain;

/**
 * Rumpun mata kuliah, dipakai untuk analisis skill gap dan jalur karier (ADV-F-05).
 * Daftar ini usulan dan perlu disesuaikan dengan kurikulum prodi.
 */
final class Cluster
{
    public const LABELS = [
        'pemrograman' => 'Pemrograman & Rekayasa Perangkat Lunak',
        'data_ai' => 'Data & Kecerdasan Artifisial',
        'jaringan_keamanan' => 'Jaringan & Keamanan',
        'sistem_informasi' => 'Sistem Informasi',
        'uiux' => 'Interaksi & Pengalaman Pengguna',
        'umum' => 'Umum & Matematika',
    ];

    /** Rumpun yang dipakai sebagai fitur kompetensi (tanpa "umum"). */
    public const COMPETENCIES = ['pemrograman', 'data_ai', 'jaringan_keamanan', 'sistem_informasi', 'uiux'];

    public static function label(string $cluster): string
    {
        return self::LABELS[$cluster] ?? $cluster;
    }
}
