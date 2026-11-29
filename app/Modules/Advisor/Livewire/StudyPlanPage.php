<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Services\StudyPlanService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Susun rencana studi (ADV-UC-04, SCR-20): validasi langsung, autosave setiap perubahan,
 * pemulihan draf setelah koneksi terputus, dan pengajuan ke Dosen PA.
 */
#[Layout('layouts.app')]
#[Title('Rencana studi')]
class StudyPlanPage extends Component
{
    /** @var list<string> kode MK terpilih */
    public array $selected = [];

    public ?string $recoveryMessage = null;

    public ?string $errorMessage = null;

    public function mount(StudyPlanService $plans): void
    {
        $profile = $this->profile();
        if ($profile !== null) {
            $this->selected = $plans->currentPlanFor($profile)->courseCodes();
        }
    }

    /** Autosave: setiap perubahan pilihan langsung disimpan (ADV-AC-08.1). */
    public function updatedSelected(StudyPlanService $plans): void
    {
        $this->persist($plans);
    }

    /**
     * Dipanggil skrip halaman bila ada draf lokal yang belum tersimpan, misalnya setelah
     * koneksi terputus lalu pulih (ADV-AC-08.2).
     *
     * @param  list<string>  $codes
     */
    public function restoreDraft(StudyPlanService $plans, array $codes): void
    {
        $this->selected = array_values(array_filter($codes, 'is_string'));

        if ($this->persist($plans)) {
            $this->recoveryMessage = 'Koneksi pulih. Draf rencana studi Anda dipulihkan tanpa kehilangan isian.';
        }
    }

    public function submit(StudyPlanService $plans): void
    {
        $profile = $this->profile();
        abort_if($profile === null, 404);

        try {
            $plans->submit($profile, $plans->currentPlanFor($profile));
            $this->errorMessage = null;
            $this->dispatch('toast', message: 'Rencana studi diajukan ke Dosen PA');
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(StudyPlanService $plans): View
    {
        $profile = $this->profile();

        if ($profile === null) {
            return view('advisor::livewire.study-plan', ['profile' => null]);
        }

        $plan = $plans->currentPlanFor($profile);

        return view('advisor::livewire.study-plan', [
            'profile' => $profile,
            'plan' => $plan,
            'options' => collect($plans->options($profile))->groupBy('type'),
            'validation' => $plans->validate($profile, $plan),
            'previousIp' => $plans->previousIp($profile),
        ]);
    }

    private function persist(StudyPlanService $plans): bool
    {
        $profile = $this->profile();
        abort_if($profile === null, 404);

        $plan = $plans->currentPlanFor($profile);
        if (! $plan->isEditable()) {
            $this->selected = $plan->courseCodes();
            $this->errorMessage = 'Rencana studi sudah diajukan dan tidak dapat diubah.';

            return false;
        }

        $saved = $plans->saveDraft($plan, $this->selected);
        $this->errorMessage = null;
        $this->dispatch('draft-saved', planId: $saved->id, at: $saved->draft_saved_at->format('H.i.s'));

        return true;
    }

    /** Mahasiswa hanya mengakses profilnya sendiri (ADV-F-01). */
    private function profile(): ?AcademicProfile
    {
        return AcademicProfile::query()->where('student_id', auth()->id())->first();
    }
}
