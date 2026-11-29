<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\AcademicRecords;
use App\Core\Contracts\Exceptions\AcademicSystemUnavailable;
use App\Core\Models\User;
use App\Modules\Advisor\AdvisorAccess;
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

    /** Profil yang sinkronnya berhasil pada panggilan terakhir syncCore(). */
    private ?AcademicProfile $lastProfile = null;

    public function __construct(
        private readonly AcademicRecords $records,
        private readonly EarlyWarningService $earlyWarnings,
        private readonly RiskPredictionService $riskPredictions,
    ) {}

    /**
     * Sinkron satu mahasiswa, lalu periksa early warning (ADV-AC-11.1) dan prediksi risiko Model A
     * (C-3 T8) bila sinkron berhasil. Bila sistem akademik tidak tersedia, keduanya tidak diubah.
     */
    public function syncStudent(User $student): string
    {
        $result = $this->syncCore($student);

        if ($this->lastProfile !== null) {
            $this->riskPredictions->predict([$this->lastProfile]);
        }

        return $result;
    }

    /** Salin data + early warning; tanpa prediksi risiko (dipanggil batch oleh syncAll). */
    private function syncCore(User $student): string
    {
        $this->lastWarningOutcome = ['diperiksa' => 0, 'dibuat' => 0, 'selesai' => 0];
        $this->lastProfile = null;

        $result = $this->copyFromSource($student);

        if ($result === self::RESULT_SYNCED) {
            $this->lastProfile = AcademicProfile::query()->where('student_id', $student->id)->firstOrFail();
            $this->lastWarningOutcome = $this->earlyWarnings->evaluate($this->lastProfile);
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

        $synced = [];

        User::query()->whereIn('role', AdvisorAccess::MAHASISWA)->each(function (User $student) use (&$summary, &$warnings, &$synced) {
            $summary[$this->syncCore($student)]++;
            foreach ($this->lastWarningOutcome as $key => $count) {
                $warnings[$key] += $count;
            }
            if ($this->lastProfile !== null) {
                $synced[] = $this->lastProfile;
            }
        });

        $this->earlyWarnings->recordSummary($warnings, $summary);

        // Prediksi risiko Model A untuk semua profil yang sinkronnya berhasil, sekaligus (adapter
        // membaginya per advisor.ai.batch_size); satu baris audit risiko.ringkasan per sinkron.
        $this->riskPredictions->recordSummary($this->riskPredictions->predict($synced), $summary);

        return $summary;
    }
}
