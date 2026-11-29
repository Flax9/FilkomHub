<?php

namespace App\Modules\Advisor\Services\Domain;

/**
 * Skala nilai huruf ke bobot (aturan bisnis murni, tanpa database).
 *
 * Asumsi (perlu dikonfirmasi dengan pedoman akademik UB): nilai D dan D+ dihitung lulus,
 * E tidak lulus. Bila mata kuliah diulang, nilai terbaik yang dipakai untuk IPK dan SKS lulus.
 */
final class GradeScale
{
    public const POINTS = [
        'A' => 4.0,
        'B+' => 3.5,
        'B' => 3.0,
        'C+' => 2.5,
        'C' => 2.0,
        'D+' => 1.5,
        'D' => 1.0,
        'E' => 0.0,
    ];

    public static function point(?string $grade): ?float
    {
        return $grade === null ? null : (self::POINTS[$grade] ?? null);
    }

    public static function isPassed(?string $grade): bool
    {
        $point = self::point($grade);

        return $point !== null && $point > 0.0;
    }
}
