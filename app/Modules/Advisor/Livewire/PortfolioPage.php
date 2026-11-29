<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\Domain\Cluster;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Portofolio mahasiswa (ADV-F-08): daftar dokumen dan status verifikasi Staf ULT.
 * Form unggah ada di PortfolioUploadForm (modal). Mahasiswa hanya melihat dokumennya sendiri
 * (profil diambil dari auth()->id()).
 */
#[Layout('layouts.app')]
#[Title('Portofolio')]
class PortfolioPage extends Component
{
    /** Render ulang daftar setelah unggah berhasil. */
    #[On('portfolio-uploaded')]
    public function refreshDocuments(): void {}

    public function render(): View
    {
        $profile = AcademicProfile::query()->where('student_id', auth()->id())->first();

        return view('advisor::livewire.portfolio', [
            'profile' => $profile,
            'documents' => $profile
                ? PortfolioDocument::query()->where('profile_id', $profile->id)->latest()->get()
                : collect(),
            'clusters' => Cluster::LABELS,
        ]);
    }
}
