<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\CourseHistory;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\EarlyWarningRules;
use Illuminate\Support\Facades\DB;

/**
 * Early warning akademik setelah sinkron (ADV-F-12, ADV-AC-11.1 s.d. 11.3).
 *
 * - Kondisi terpenuhi dan belum ada peringatan Aktif untuk semester ini: buat peringatan dan
 *   kirim notifikasi penting ke mahasiswa dan Dosen PA-nya. Peringatan Aktif jenis sama dari
 *   semester lama ditutup.
 * - Kondisi tetap terpenuhi: data dasar diperbarui, tanpa notifikasi ulang (ADV-AC-11.2).
 * - Kondisi hilang: peringatan Aktif menjadi Selesai (ADV-AC-11.3).
 *
 * Ambang dibaca dari parameter regulasi yang berlaku pada hari pemeriksaan (ADV-F-13).
 * Audit hanya early_warning.dibuat dan early_warning.selesai; ringkasan per sinkron dicatat
 * oleh recordSummary(), bukan per mahasiswa.
 */
class EarlyWarningService
{
    public function __construct(private readonly RegulationService $regulations) {}

    /** Versi ambang yang berlaku hari ini, atau null bila belum diatur. */
    public function thresholdVersion(): ?RegulationParam
    {
        return $this->regulations->active(RegulationParam::KEY_EARLY_WARNING);
    }

    /**
     * @return array{diperiksa: int, dibuat: int, selesai: int}
     */
    public function evaluate(AcademicProfile $profile): array
    {
        $outcome = ['diperiksa' => 0, 'dibuat' => 0, 'selesai' => 0];
        $version = $this->thresholdVersion();
        if ($version === null) {
            return $outcome; // tanpa ambang tidak ada pemeriksaan
        }

        $profile->loadMissing('curriculum');
        $findings = EarlyWarningRules::evaluate(
            currentSemester: $profile->current_semester,
            semesterGpa: AcademicCalculator::semesterGpa($this->records($profile)),
            creditsPassed: $profile->credits_passed,
            minCredits: $profile->curriculum->min_credits,
            maxSemesters: $profile->curriculum->max_semesters,
            targetPerSemester: (int) $this->regulations->value(RegulationParam::KEY_CREDITS_PER_SEMESTER, default: 18),
            thresholds: $version->value,
        );
        $outcome['diperiksa'] = 1;

        $common = [
            'versi_ambang' => $version->id,
            'ambang_berlaku_mulai' => $version->effective_from->toDateString(),
            'sinkron' => $profile->synced_at?->toIso8601String(),
        ];

        /** @var list<EarlyWarning> $toNotify */
        $toNotify = [];

        DB::transaction(function () use ($profile, $findings, $common, &$toNotify, &$outcome) {
            $active = EarlyWarning::query()->where('profile_id', $profile->id)->active()->lockForUpdate()->get()->keyBy('type');

            foreach (EarlyWarningRules::TYPES as $type) {
                $current = $active->get($type);

                if (! isset($findings[$type])) {
                    if ($current !== null) {
                        $this->resolve($current, 'kondisi_tidak_terpenuhi');
                        $outcome['selesai']++;
                    }

                    continue;
                }

                $details = $findings[$type] + $common;

                if ($current !== null && $current->semester === $profile->current_semester) {
                    $current->update(['details' => $details]);

                    continue;
                }

                if ($current !== null) {
                    $this->resolve($current, 'semester_baru');
                    $outcome['selesai']++;
                }

                $warning = EarlyWarning::query()->firstOrNew([
                    'profile_id' => $profile->id,
                    'type' => $type,
                    'semester' => $profile->current_semester,
                ]);
                $reactivated = $warning->exists; // pernah Selesai di semester yang sama
                $warning->fill([
                    'student_id' => $profile->student_id,
                    'status' => EarlyWarning::STATUS_AKTIF,
                    'details' => $details,
                    'detected_at' => now(),
                    'resolved_at' => null,
                ])->save();

                AuditLog::record(null, 'early_warning.dibuat', 'early_warning', $warning->id, null, [
                    'mahasiswa' => $profile->student_id, 'jenis' => $type, 'semester' => $warning->semester,
                    'aktif_kembali' => $reactivated, 'data' => $details,
                ]);
                $outcome['dibuat']++;

                // Notifikasi sekali per mahasiswa + jenis + semester; aktif kembali di semester
                // yang sama tidak dikirim ulang (kunci idempotensinya sama, ADV-AC-11.2).
                if (! $reactivated) {
                    $toNotify[] = $warning;
                }
            }
        });

        foreach ($toNotify as $warning) {
            $this->notify($profile, $warning);
        }

        return $outcome;
    }

    /**
     * Satu baris audit per sinkron (bukan per mahasiswa).
     *
     * @param  array{diperiksa: int, dibuat: int, selesai: int}  $outcome
     * @param  array<string, int>  $syncSummary
     */
    public function recordSummary(array $outcome, array $syncSummary): void
    {
        $version = $this->thresholdVersion();

        AuditLog::record(null, 'early_warning.ringkasan', 'early_warning', null, null, $outcome + [
            'sinkron' => $syncSummary,
            'versi_ambang' => $version?->id,
            'ambang' => $version?->value,
        ]);
    }

    /** Kunci idempotensi per mahasiswa + jenis + semester, dipisah per penerima. */
    public static function idempotencyKey(EarlyWarning $warning, int $recipientId): string
    {
        return "advisor:early-warning:{$warning->student_id}:{$warning->type}:smt{$warning->semester}:{$recipientId}";
    }

    private function resolve(EarlyWarning $warning, string $reason): void
    {
        $warning->update([
            'status' => EarlyWarning::STATUS_SELESAI,
            'resolved_at' => now(),
            'details' => ($warning->details ?? []) + ['alasan_selesai' => $reason],
        ]);

        AuditLog::record(null, 'early_warning.selesai', 'early_warning', $warning->id,
            ['status' => EarlyWarning::STATUS_AKTIF],
            ['status' => EarlyWarning::STATUS_SELESAI, 'mahasiswa' => $warning->student_id, 'jenis' => $warning->type, 'alasan' => $reason],
        );
    }

    private function notify(AcademicProfile $profile, EarlyWarning $warning): void
    {
        $title = 'Early warning akademik: '.$warning->label();

        NotificationRequested::dispatch(
            $profile->student_id,
            'advisor',
            $title,
            $warning->basis().' Diskusikan rencana pemulihan dengan Dosen PA.',
            route('advisor.dashboard'),
            NotificationRequested::LEVEL_PENTING,
            self::idempotencyKey($warning, $profile->student_id),
        );

        $lecturerId = AdvisorAssignment::query()->where('student_id', $profile->student_id)->value('lecturer_id');
        if ($lecturerId !== null) {
            NotificationRequested::dispatch(
                (int) $lecturerId,
                'advisor',
                $title,
                "Mahasiswa bimbingan {$profile->nim}: ".$warning->basis(),
                route('advisor.supervision.show', $profile->student_id),
                NotificationRequested::LEVEL_PENTING,
                self::idempotencyKey($warning, (int) $lecturerId),
            );
        }
    }

    /** @return list<CourseRecord> */
    private function records(AcademicProfile $profile): array
    {
        return $profile->courseHistories()->get()
            ->map(fn (CourseHistory $h) => new CourseRecord($h->course_code, $h->course_name, $h->credits, $h->semester_taken, $h->grade))
            ->all();
    }
}
