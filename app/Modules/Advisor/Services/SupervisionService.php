<?php

namespace App\Modules\Advisor\Services;

use App\Core\Models\User;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\Escalation;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Akses Dosen PA ke mahasiswa bimbingan (ADV-UC-06). Dosen PA hanya melihat mahasiswa
 * bimbingannya (ADV-AC-01.2, ADV-AC-05.3); setiap akses dicatat (ADV-AC-05.4).
 */
class SupervisionService
{
    /**
     * @return Collection<int, array{student: User, profile: ?AcademicProfile, plan: ?StudyPlan, warnings: Collection<int, EarlyWarning>, risk: ?StudyRiskPrediction, open_escalations: int}>
     */
    public function studentsOf(int $lecturerId): Collection
    {
        $studentIds = AdvisorAssignment::query()->where('lecturer_id', $lecturerId)->pluck('student_id');

        $profiles = AcademicProfile::query()->whereIn('student_id', $studentIds)->get()->keyBy('student_id');
        $plans = StudyPlan::query()->whereIn('student_id', $studentIds)->orderByDesc('target_semester')->get()->groupBy('student_id');
        // Penanda early warning di daftar bimbingan (ADV-F-12).
        $warnings = EarlyWarning::query()->active()->whereIn('student_id', $studentIds)->orderBy('type')->get()->groupBy('student_id');
        // Prediksi risiko studi Model A (C-3 T8): semester terbaru per mahasiswa bimbingan.
        $risks = StudyRiskPrediction::query()->whereIn('student_id', $studentIds)->orderByDesc('semester')->get()->unique('student_id')->keyBy('student_id');

        // Kasus eskalasi yang menunggu jawaban Dosen PA (ADV-AC-10.1).
        $openCases = Escalation::query()->whereIn('student_id', $studentIds)
            ->where('type', Escalation::TYPE_DOSEN_PA)->where('status', Escalation::STATUS_DIAJUKAN)
            ->selectRaw('student_id, count(*) as jumlah')->groupBy('student_id')->pluck('jumlah', 'student_id');

        return User::query()->whereIn('id', $studentIds)->orderBy('name')->get()->map(fn (User $student) => [
            'student' => $student,
            'profile' => $profiles->get($student->id),
            'plan' => $plans->get($student->id)?->first(),
            'warnings' => $warnings->get($student->id, collect()),
            'risk' => $risks->get($student->id),
            'open_escalations' => (int) $openCases->get($student->id, 0),
        ]);
    }

    /** Pastikan mahasiswa adalah bimbingan dosen ini; bila bukan, tolak 403 dan catat. */
    public function authorize(int $lecturerId, int $studentId): void
    {
        $allowed = AdvisorAssignment::query()
            ->where('lecturer_id', $lecturerId)
            ->where('student_id', $studentId)
            ->exists();

        if (! $allowed) {
            AuditLog::record($lecturerId, 'akses_ditolak', 'academic_profile', $studentId);

            throw new HttpException(403, 'Mahasiswa ini bukan bimbingan Anda.');
        }

        AuditLog::record($lecturerId, 'akses_data_akademik', 'academic_profile', $studentId);
    }
}
