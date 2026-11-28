<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;
use App\Modules\Advisor\Services\Domain\PlanValidation;
use App\Modules\Advisor\Services\Domain\StudyPlanValidator;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Use case rencana studi (ADV-UC-04, ADV-UC-06): susun draf dengan autosave, validasi,
 * ajukan ke Dosen PA, dan tinjauan Dosen PA.
 */
class StudyPlanService
{
    public function __construct(private readonly RegulationService $regulations) {}

    /** Rencana untuk semester berikutnya; dibuat sebagai Draf bila belum ada. */
    public function currentPlanFor(AcademicProfile $profile): StudyPlan
    {
        $target = $profile->current_semester + 1;

        return StudyPlan::query()->with('items')->firstOrCreate(
            ['student_id' => $profile->student_id, 'target_semester' => $target],
            ['semester' => "Semester {$target}", 'status' => StudyPlan::STATUS_DRAF],
        );
    }

    /** IP semester terakhir yang nilainya sudah keluar (dasar batas SKS). */
    public function previousIp(AcademicProfile $profile): float
    {
        $ips = AcademicCalculator::semesterGpa($this->records($profile));

        return $ips === [] ? 0.0 : (float) end($ips);
    }

    public function validator(AcademicProfile $profile): StudyPlanValidator
    {
        $catalog = Course::query()
            ->where('curriculum_id', $profile->curriculum_id)
            ->get()
            ->mapWithKeys(fn (Course $c) => [$c->code => [
                'name' => $c->name,
                'credits' => $c->credits,
                'prerequisites' => $c->prerequisites ?? [],
            ]])
            ->all();

        $bestGrades = array_map(
            fn (CourseRecord $r) => $r->grade,
            AcademicCalculator::bestAttempts($this->records($profile)),
        );

        return new StudyPlanValidator(
            $catalog,
            $bestGrades,
            $this->regulations->value(RegulationParam::KEY_CREDIT_LIMITS, default: []),
        );
    }

    public function validate(AcademicProfile $profile, StudyPlan $plan): PlanValidation
    {
        return $this->validator($profile)->validate($plan->courseCodes(), $this->previousIp($profile));
    }

    /**
     * Simpan draf (dipanggil otomatis setiap perubahan, ADV-NF-04 / ADV-AC-08.1).
     *
     * @param  list<string>  $courseCodes
     */
    public function saveDraft(StudyPlan $plan, array $courseCodes): StudyPlan
    {
        if (! $plan->isEditable()) {
            throw new DomainException('Rencana studi yang sudah diajukan tidak dapat diubah.');
        }

        DB::transaction(function () use ($plan, $courseCodes) {
            $plan->items()->delete();
            $plan->items()->createMany(array_map(fn (string $code) => ['course_code' => $code], array_values(array_unique($courseCodes))));
            $plan->update(['status' => StudyPlan::STATUS_DRAF, 'draft_saved_at' => now()]);
        });

        return $plan->refresh()->load('items');
    }

    /** Ajukan ke Dosen PA; hanya bila lolos validasi (ADV-AC-09.3). */
    public function submit(AcademicProfile $profile, StudyPlan $plan): StudyPlan
    {
        if (! $plan->isEditable()) {
            throw new DomainException('Rencana studi sudah diajukan.');
        }
        if ($plan->items()->count() === 0) {
            throw new DomainException('Pilih minimal satu mata kuliah sebelum mengajukan.');
        }
        if (! $this->validate($profile, $plan)->passes()) {
            throw new DomainException('Rencana studi masih melanggar aturan.');
        }

        $plan->update(['status' => StudyPlan::STATUS_DIAJUKAN, 'submitted_at' => now()]);
        AuditLog::record($profile->student_id, 'rencana_studi.diajukan', 'study_plan', $plan->id, null, ['items' => $plan->courseCodes()]);

        $lecturerId = AdvisorAssignment::query()->where('student_id', $profile->student_id)->value('lecturer_id');
        if ($lecturerId !== null) {
            NotificationRequested::dispatch(
                (int) $lecturerId,
                'advisor',
                'Rencana studi menunggu tinjauan',
                "Mahasiswa bimbingan {$profile->nim} mengajukan rencana studi {$plan->semester}.",
                route('advisor.supervision.show', $profile->student_id),
                NotificationRequested::LEVEL_INFO,
                "advisor:rencana-diajukan:{$plan->id}:".$plan->submitted_at->timestamp,
            );
        }

        return $plan;
    }

    /** Tinjauan Dosen PA: setujui atau minta revisi dengan catatan (ADV-AC-05.2). */
    public function review(StudyPlan $plan, int $lecturerId, bool $approve, ?string $note): StudyPlan
    {
        if ($plan->status !== StudyPlan::STATUS_DIAJUKAN) {
            throw new DomainException('Hanya rencana berstatus Diajukan yang dapat ditinjau.');
        }
        if (! $approve && blank($note)) {
            throw new DomainException('Catatan wajib diisi bila meminta revisi.');
        }

        $old = ['status' => $plan->status];
        $plan->update([
            'status' => $approve ? StudyPlan::STATUS_DISETUJUI : StudyPlan::STATUS_PERLU_REVISI,
            'reviewed_by' => $lecturerId,
            'reviewed_at' => now(),
            'lecturer_note' => $note,
        ]);
        AuditLog::record($lecturerId, 'rencana_studi.ditinjau', 'study_plan', $plan->id, $old, ['status' => $plan->status, 'catatan' => $note]);

        NotificationRequested::dispatch(
            $plan->student_id,
            'advisor',
            $approve ? 'Rencana studi disetujui Dosen PA' : 'Rencana studi perlu revisi',
            $approve ? "Rencana studi {$plan->semester} Anda disetujui." : "Catatan Dosen PA: {$note}",
            route('advisor.plan'),
            NotificationRequested::LEVEL_INFO,
            "advisor:rencana-ditinjau:{$plan->id}:".$plan->reviewed_at->timestamp,
        );

        return $plan;
    }

    /**
     * Pilihan mata kuliah untuk disusun: semua MK kurikulum yang belum lulus dengan nilai >= C.
     *
     * @return list<array{code: string, name: string, credits: int, type: string, semester: int, prerequisites_met: bool}>
     */
    public function options(AcademicProfile $profile): array
    {
        $best = AcademicCalculator::bestAttempts($this->records($profile));
        $minPoint = GradeScale::point(StudyPlanValidator::MIN_GRADE_NO_RETAKE);

        return Course::query()
            ->where('curriculum_id', $profile->curriculum_id)
            ->orderBy('recommended_semester')->orderBy('code')
            ->get()
            ->reject(fn (Course $c) => isset($best[$c->code]) && GradeScale::point($best[$c->code]->grade) >= $minPoint)
            ->map(fn (Course $c) => [
                'code' => $c->code,
                'name' => $c->name,
                'credits' => $c->credits,
                'type' => $c->type,
                'semester' => $c->recommended_semester,
                'prerequisites_met' => collect($c->prerequisites ?? [])->every(fn ($p) => GradeScale::isPassed($best[$p]->grade ?? null)),
            ])
            ->values()
            ->all();
    }

    /** @return list<CourseRecord> */
    private function records(AcademicProfile $profile): array
    {
        return $profile->courseHistories()
            ->get()
            ->map(fn ($h) => new CourseRecord($h->course_code, $h->course_name, $h->credits, $h->semester_taken, $h->grade))
            ->all();
    }
}
