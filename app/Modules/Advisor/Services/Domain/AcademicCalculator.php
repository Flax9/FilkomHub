<?php

namespace App\Modules\Advisor\Services\Domain;

use App\Core\Contracts\Data\CourseRecord;

/**
 * Perhitungan IPK, IP semester, dan SKS lulus dari riwayat mata kuliah (aturan bisnis murni).
 */
final class AcademicCalculator
{
    /**
     * Ambil satu pengambilan terbaik per mata kuliah (nilai tertinggi; bila sama, yang terakhir).
     * Pengambilan tanpa nilai (sedang berjalan) diabaikan.
     *
     * @param  list<CourseRecord>  $records
     * @return array<string, CourseRecord> kunci = kode MK
     */
    public static function bestAttempts(array $records): array
    {
        $best = [];

        foreach ($records as $record) {
            $point = GradeScale::point($record->grade);
            if ($point === null) {
                continue;
            }

            $current = $best[$record->courseCode] ?? null;
            if ($current === null || $point >= GradeScale::point($current->grade)) {
                $best[$record->courseCode] = $record;
            }
        }

        return $best;
    }

    /** @param list<CourseRecord> $records */
    public static function gpa(array $records): float
    {
        return self::weightedAverage(array_values(self::bestAttempts($records)));
    }

    /** @param list<CourseRecord> $records */
    public static function creditsPassed(array $records): int
    {
        $total = 0;
        foreach (self::bestAttempts($records) as $record) {
            if (GradeScale::isPassed($record->grade)) {
                $total += $record->credits;
            }
        }

        return $total;
    }

    /**
     * IP per semester (semua pengambilan di semester itu, termasuk yang tidak lulus).
     *
     * @param  list<CourseRecord>  $records
     * @return array<int, float> kunci = semester, terurut naik
     */
    public static function semesterGpa(array $records): array
    {
        $bySemester = [];
        foreach ($records as $record) {
            if (GradeScale::point($record->grade) !== null) {
                $bySemester[$record->semesterTaken][] = $record;
            }
        }
        ksort($bySemester);

        return array_map(fn (array $items) => self::weightedAverage($items), $bySemester);
    }

    /** @param list<CourseRecord> $records */
    private static function weightedAverage(array $records): float
    {
        $credits = 0;
        $weighted = 0.0;

        foreach ($records as $record) {
            $credits += $record->credits;
            $weighted += $record->credits * GradeScale::point($record->grade);
        }

        return $credits === 0 ? 0.0 : round($weighted / $credits, 2);
    }
}
