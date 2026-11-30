<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Services\RecommendationService;
use App\Modules\Advisor\Services\SupervisionService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Skill gap mahasiswa bimbingan untuk Dosen PA (ADV-AC-05.1, DEF-ADV-025). Dimuat lazy agar profil
 * bimbingan langsung tampil sementara model AI menghitung jalur (ADV-NF-01). Mode cadangan: skill
 * gap tidak ditampilkan, sama seperti halaman Rekomendasi (SCR-21b, DEF-ADV-023).
 */
#[Lazy]
class SupervisionSkillGap extends Component
{
    #[Locked]
    public int $studentId;

    public function mount(SupervisionService $supervision, int $studentId): void
    {
        // Komponen anak bisa dipanggil langsung lewat Livewire: periksa lagi bahwa ini mahasiswa bimbingan.
        $supervision->authorize((int) auth()->id(), $studentId);
        $this->studentId = $studentId;
    }

    public function placeholder(): View
    {
        return view('advisor::livewire.supervision-skill-gap-placeholder');
    }

    public function render(RecommendationService $recommendations): View
    {
        $profile = AcademicProfile::query()->where('student_id', $this->studentId)->first();

        return view('advisor::livewire.supervision-skill-gap', [
            'rec' => $profile ? $recommendations->forProfile($profile) : null,
        ]);
    }
}
