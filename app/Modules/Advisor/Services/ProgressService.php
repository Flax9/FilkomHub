<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Data\CourseRecord;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\CourseHistory;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;

/**
 * Menyusun ringkasan kemajuan studi dari salinan data akademik dan portofolio terverifikasi
 * (ADV-F-02, ADV-F-03). Hanya dokumen Terverifikasi yang dihitung SKM (ADV-AC-02.2).
 */
class ProgressService
{
    public function forStudent(int $studentId): ?ProgressSummary
    {
        $profile = AcademicProfile::query()
            ->with(['curriculum', 'courseHistories'])
            ->where('student_id', $studentId)
            ->first();

        if ($profile === null) {
            return null;
        }

        $records = $profile->courseHistories
            ->map(fn (CourseHistory $h) => new CourseRecord($h->course_code, $h->course_name, $h->credits, $h->semester_taken, $h->grade))
            ->all();

        $documents = PortfolioDocument::query()->where('profile_id', $profile->id);

        return new ProgressSummary(
            nim: $profile->nim,
            prodi: $profile->prodi,
            currentSemester: $profile->current_semester,
            ipk: (float) $profile->ipk,
            creditsPassed: $profile->credits_passed,
            minCredits: $profile->curriculum->min_credits,
            skmVerified: (int) (clone $documents)->verified()->sum('skm_points'),
            minSkm: $profile->curriculum->min_skm,
            pendingDocuments: (clone $documents)->where('status', PortfolioDocument::STATUS_MENUNGGU)->count(),
            semesterGpa: AcademicCalculator::semesterGpa($records),
            outstandingMandatory: $this->outstandingMandatory($profile, $records),
            syncedAt: $profile->synced_at,
            academicSystemAvailable: (bool) config('advisor.akademik_available'),
        );
    }

    /**
     * Mata kuliah wajib yang belum lulus, termasuk yang sedang diambil.
     *
     * @param  list<CourseRecord>  $records
     * @return list<array{code: string, name: string, credits: int, semester: int, in_progress: bool}>
     */
    private function outstandingMandatory(AcademicProfile $profile, array $records): array
    {
        $passed = array_keys(array_filter(
            AcademicCalculator::bestAttempts($records),
            fn (CourseRecord $r) => GradeScale::isPassed($r->grade),
        ));
        $inProgress = collect($records)->whereNull('grade')->pluck('courseCode')->all();

        return Course::query()
            ->where('curriculum_id', $profile->curriculum_id)
            ->where('type', Course::TYPE_WAJIB)
            ->whereNotIn('code', $passed)
            ->orderBy('recommended_semester')
            ->get()
            ->map(fn (Course $c) => [
                'code' => $c->code,
                'name' => $c->name,
                'credits' => $c->credits,
                'semester' => $c->recommended_semester,
                'in_progress' => in_array($c->code, $inProgress, true),
            ])
            ->all();
    }
}
