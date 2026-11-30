<?php

namespace App\Modules\Advisor\Livewire;

use App\Core\Models\User;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\Escalation;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use App\Modules\Advisor\Services\EscalationService;
use App\Modules\Advisor\Services\ProgressService;
use App\Modules\Advisor\Services\StudyPlanService;
use App\Modules\Advisor\Services\SupervisionService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Profil mahasiswa bimbingan: kemajuan studi, skill gap, tinjauan rencana studi (ADV-AC-05.1, 05.2),
 * dan kasus eskalasi yang dijawab Dosen PA (ADV-AC-10.1, 10.4).
 */
#[Layout('layouts.app')]
#[Title('Mahasiswa bimbingan')]
class SupervisionDetail extends Component
{
    public int $studentId;

    public string $note = '';

    public ?string $errorMessage = null;

    /** @var array<int, string> jawaban per kasus eskalasi */
    public array $answers = [];

    /** @var array<int, string> pesan galat per kasus eskalasi */
    public array $answerErrors = [];

    public function mount(SupervisionService $supervision, int $student): void
    {
        $supervision->authorize((int) auth()->id(), $student);
        $this->studentId = $student;
    }

    public function approve(StudyPlanService $plans, SupervisionService $supervision): void
    {
        $this->review($plans, $supervision, true);
    }

    public function requestRevision(StudyPlanService $plans, SupervisionService $supervision): void
    {
        $this->review($plans, $supervision, false);
    }

    /** Jawab kasus eskalasi mahasiswa bimbingan (ADV-AC-10.4). */
    public function answer(int $escalationId, EscalationService $escalations, SupervisionService $supervision): void
    {
        $supervision->authorize((int) auth()->id(), $this->studentId);
        $escalation = Escalation::query()
            ->where('student_id', $this->studentId)
            ->where('type', Escalation::TYPE_DOSEN_PA)
            ->find($escalationId);
        abort_if($escalation === null, 404);

        try {
            $escalations->answer($escalation, (int) auth()->id(), (string) ($this->answers[$escalationId] ?? ''));
            unset($this->answers[$escalationId], $this->answerErrors[$escalationId]);
            $this->dispatch('toast', message: 'Jawaban eskalasi terkirim');
        } catch (DomainException $e) {
            $this->answerErrors[$escalationId] = $e->getMessage();
        }
    }

    public function render(ProgressService $progress, StudyPlanService $plans): View
    {
        $profile = AcademicProfile::query()->where('student_id', $this->studentId)->first();
        $plan = StudyPlan::query()->with('items')->where('student_id', $this->studentId)->orderByDesc('target_semester')->first();

        return view('advisor::livewire.supervision-detail', [
            'student' => User::query()->findOrFail($this->studentId),
            'summary' => $progress->forStudent($this->studentId),
            'plan' => $plan,
            'validation' => $profile && $plan ? $plans->validate($profile, $plan) : null,
            'catalog' => $profile
                ? Course::query()->where('curriculum_id', $profile->curriculum_id)->get()->keyBy('code')
                : collect(),
            'warnings' => EarlyWarning::query()->active()->where('student_id', $this->studentId)->orderBy('type')->get(),
            'risk' => StudyRiskPrediction::query()->where('student_id', $this->studentId)->orderByDesc('semester')->first(),
            // Portofolio mahasiswa bimbingan; berkas dibuka lewat route yang memeriksa Dosen PA (PLT-NF-05).
            'documents' => $profile
                ? PortfolioDocument::query()->where('profile_id', $profile->id)->latest()->get()
                : collect(),
            // Kasus eskalasi ke Dosen PA dari mahasiswa ini, terbaru dahulu (ADV-AC-10.1).
            'escalations' => Escalation::query()
                ->where('student_id', $this->studentId)
                ->where('type', Escalation::TYPE_DOSEN_PA)
                ->latest('id')->get(),
        ]);
    }

    private function review(StudyPlanService $plans, SupervisionService $supervision, bool $approve): void
    {
        $supervision->authorize((int) auth()->id(), $this->studentId);

        $plan = StudyPlan::query()->where('student_id', $this->studentId)->orderByDesc('target_semester')->first();
        abort_if($plan === null, 404);

        try {
            $plans->review($plan, (int) auth()->id(), $approve, trim($this->note) ?: null);
            $this->errorMessage = null;
            $this->note = '';
            $this->dispatch('toast', message: $approve ? 'Rencana studi disetujui' : 'Permintaan revisi dikirim');
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }
}
