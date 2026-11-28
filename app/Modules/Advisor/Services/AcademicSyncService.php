<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\AcademicRecords;
use App\Core\Contracts\Exceptions\AcademicSystemUnavailable;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Curriculum;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menyalin data akademik dari sistem akademik ke schema advisor (ADV-F-02, ADV-UC-03).
 *
 * Bila sistem akademik tidak tersedia, data lama TIDAK dihapus, sehingga dasbor tetap
 * menampilkan data sinkron terakhir beserta waktunya (ADV-NF-04).
 */
class AcademicSyncService
{
    public const RESULT_SYNCED = 'synced';

    public const RESULT_NOT_FOUND = 'not_found';

    public const RESULT_UNAVAILABLE = 'unavailable';

    /** @var array{diperiksa: int, dibuat: int, selesai: int} hasil early warning sinkron terakhir */
    private array $lastWarningOutcome = ['diperiksa' => 0, 'dibuat' => 0, 'selesai' => 0];

    public function __construct(
        private readonly AcademicRecords $records,
        private readonly EarlyWarningService $earlyWarnings,
    ) {}

    /**
     * Sinkron satu mahasiswa, lalu periksa early warning bila sinkron berhasil (ADV-AC-11.1).
     * Bila sistem akademik tidak tersedia, peringatan tidak dibuat maupun diselesaikan.
     */
    public function syncStudent(User $student): string
    {
        $this->lastWarningOutcome = ['diperiksa' => 0, 'dibuat' => 0, 'selesai' => 0];

        $result = $this->copyFromSource($student);

        if ($result === self::RESULT_SYNCED) {
            $profile = AcademicProfile::query()->where('student_id', $student->id)->firstOrFail();
            $this->lastWarningOutcome = $this->earlyWarnings->evaluate($profile);
        }

        return $result;
    }

    private function copyFromSource(User $student): string
    {
        try {
            $profile = $this->records->profile($student->nim_nip);
            if ($profile === null) {
                return self::RESULT_NOT_FOUND;
            }
            $history = $this->records->courseHistory($student->nim_nip);
        } catch (AcademicSystemUnavailable $e) {
            Log::warning('Sinkron akademik gagal: sistem akademik tidak tersedia.', ['student_id' => $student->id]);

            return self::RESULT_UNAVAILABLE;
        }

        $curriculum = Curriculum::query()->where('code', $profile->curriculumCode)->firstOrFail();

        DB::transaction(function () use ($student, $profile, $history, $curriculum) {
            $local = AcademicProfile::query()->updateOrCreate(
                ['student_id' => $student->id],
                [
                    'nim' => $profile->nim,
                    'prodi' => $profile->prodi,
                    'angkatan' => $profile->angkatan,
                    'curriculum_id' => $curriculum->id,
                    'current_semester' => $profile->currentSemester,
                    'ipk' => AcademicCalculator::gpa($history),
                    'credits_passed' => AcademicCalculator::creditsPassed($history),
                    'synced_at' => now(),
                ],
            );

            // Salinan baca-saja: ganti seluruh riwayat dengan versi terbaru dari sumber.
            $local->courseHistories()->delete();
            $local->courseHistories()->createMany(array_map(fn ($record) => [
                'course_code' => $record->courseCode,
                'course_name' => $record->courseName,
                'credits' => $record->credits,
                'semester_taken' => $record->semesterTaken,
                'grade' => $record->grade,
                'grade_point' => GradeScale::point($record->grade),
                'passed' => GradeScale::isPassed($record->grade),
            ], $history));
        });

        return self::RESULT_SYNCED;
    }

    /**
     * Sinkron semua mahasiswa (penjadwal harian dan advisor:sync-akademik, ADV-NF-10), lalu
     * catat SATU baris audit ringkasan early warning untuk seluruh sinkron.
     *
     * @return array<string, int> jumlah per hasil
     */
    public function syncAll(): array
    {
        $summary = [self::RESULT_SYNCED => 0, self::RESULT_NOT_FOUND => 0, self::RESULT_UNAVAILABLE => 0];
        $warnings = ['diperiksa' => 0, 'dibuat' => 0, 'selesai' => 0];

        User::query()->where('role', Role::MAHASISWA)->each(function (User $student) use (&$summary, &$warnings) {
            $summary[$this->syncStudent($student)]++;
            foreach ($this->lastWarningOutcome as $key => $count) {
                $warnings[$key] += $count;
            }
        });

        $this->earlyWarnings->recordSummary($warnings, $summary);

        return $summary;
    }
}
