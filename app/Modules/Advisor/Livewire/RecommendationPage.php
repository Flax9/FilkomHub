<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Services\RecommendationService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Halaman Rekomendasi (C-3 T10, ADV-F-05): jalur karier, skill gap, dan mata kuliah pilihan yang
 * disarankan dengan tombol "Tambah ke rencana". Mahasiswa hanya melihat datanya sendiri (auth()->id()).
 * ADV-NF-01 (<= 5 detik dengan indikator proses): komponen lazy, sehingga halaman langsung tampil dengan
 * placeholder (skeleton + status) lalu memuat hasil AI; timeout jalur 3 dtk (DEF-ADV-016).
 */
#[Lazy]
#[Layout('layouts.app')]
#[Title('Rekomendasi')]
class RecommendationPage extends Component
{
    /** Kode MK yang sedang disarankan; hanya ini yang boleh ditambahkan dari halaman ini. */
    #[Locked]
    public array $suggested = [];

    public ?string $message = null;

    public bool $messageOk = true;

    public function add(string $code, RecommendationService $recommendations): void
    {
        $profile = AcademicProfile::query()->where('student_id', auth()->id())->firstOrFail();

        if (! in_array($code, $this->suggested, true)) {
            $this->flash(false, 'Mata kuliah ini tidak ada dalam daftar saran.');

            return;
        }

        try {
            $recommendations->addToPlan($profile, $code);
            $name = Course::query()->where('curriculum_id', $profile->curriculum_id)->where('code', $code)->value('name');
            $this->flash(true, "{$name} ditambahkan ke draf rencana studi.");
            $this->dispatch('toast', message: 'Ditambahkan ke rencana studi');
        } catch (DomainException $e) {
            $this->flash(false, $e->getMessage());
        }
    }

    /** Indikator proses selama menunggu AI (DEF-ADV-016). */
    public function placeholder(): View
    {
        return view('advisor::livewire.recommendation-placeholder');
    }

    public function render(RecommendationService $recommendations): View
    {
        $profile = AcademicProfile::query()->where('student_id', auth()->id())->first();
        $recommendation = $profile ? $recommendations->forProfile($profile) : null;
        $this->suggested = $recommendation ? array_column($recommendation->courses, 'code') : [];

        return view('advisor::livewire.recommendation', ['rec' => $recommendation]);
    }

    private function flash(bool $ok, string $message): void
    {
        $this->messageOk = $ok;
        $this->message = $message;
    }
}
