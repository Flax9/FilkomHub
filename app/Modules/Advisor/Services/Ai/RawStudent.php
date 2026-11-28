<?php

namespace App\Modules\Advisor\Services\Ai;

use App\Core\Contracts\Data\CourseRecord;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\CourseHistory;
use App\Modules\Advisor\Models\PortfolioDocument;

/**
 * Data mentah mahasiswa dengan format yang sama dengan ai-service (generator dan fixture paritas):
 *   ['current_semester' => int,
 *    'history' => [[kode, semester, nilai|null], ...],
 *    'portfolio' => [['kategori', 'rumpun', 'tingkat', 'poin_skm', 'status'], ...]]
 */
final class RawStudent
{
    /** @return array{current_semester: int, history: list<array{0: string, 1: int, 2: ?string}>, portfolio: list<array<string, mixed>>} */
    public static function fromProfile(AcademicProfile $profile): array
    {
        return [
            'current_semester' => (int) $profile->current_semester,
            'history' => $profile->courseHistories()->orderBy('id')->get()
                ->map(fn (CourseHistory $h) => [$h->course_code, (int) $h->semester_taken, $h->grade])
                ->all(),
            'portfolio' => PortfolioDocument::query()->where('profile_id', $profile->id)->orderBy('id')->get()
                ->map(fn (PortfolioDocument $d) => [
                    'kategori' => $d->category,
                    'rumpun' => $d->cluster,
                    'tingkat' => $d->level,
                    'poin_skm' => (int) $d->skm_points,
                    'status' => $d->status,
                ])
                ->all(),
        ];
    }

    /**
     * Riwayat sebagai CourseRecord dengan SKS dari katalog spec; kode di luar katalog diabaikan
     * (sama dengan ai-service).
     *
     * @param  list<array{0: string, 1: int, 2: ?string}>  $history
     * @param  array<string, array<string, mixed>>  $catalog
     * @return list<CourseRecord>
     */
    public static function records(array $history, array $catalog): array
    {
        $records = [];
        foreach ($history as [$code, $semester, $grade]) {
            if (isset($catalog[$code])) {
                $records[] = new CourseRecord($code, $code, (int) $catalog[$code]['sks'], (int) $semester, $grade);
            }
        }

        return $records;
    }

    /**
     * @param  list<array<string, mixed>>  $portfolio
     * @return list<array<string, mixed>>
     */
    public static function verified(array $portfolio, FeatureSpec $spec): array
    {
        $status = $spec->shared()['status_dokumen_dihitung'];

        return array_values(array_filter($portfolio, fn (array $d) => ($d['status'] ?? null) === $status));
    }
}
