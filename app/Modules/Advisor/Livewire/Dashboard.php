<?php

namespace App\Modules\Advisor\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\CareerFeatureExtractor;
use App\Modules\Advisor\Services\Domain\GradeScale;
use App\Modules\Advisor\Services\EscalationService;
use App\Modules\Advisor\Services\ProgressService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dasbor kemajuan studi (ADV-F-03, ADV-UC-02, SCR-19).
 * Mahasiswa hanya melihat datanya sendiri: data diambil dari auth()->id(), bukan dari parameter.
 */
#[Layout('layouts.app')]
#[Title('Dasbor studi')]
class Dashboard extends Component
{
    /** Sementara: uji kontrak ADV -> POR sampai fitur eskalasi (ADV-F-07) selesai. */
    public function sendTestEscalation(EscalationService $escalations): void
    {
        abort_unless(auth()->user()->hasRole(Role::MAHASISWA), 403);

        $escalations->escalateToHelpdesk(
            (int) auth()->id(),
            'Uji eskalasi fondasi',
            'Tiket uji dari modul Advisor untuk memeriksa event EscalationTicketRequested.',
        );

        $this->dispatch('toast', message: 'Eskalasi uji dikirim ke Portal');
    }

    /** Render ulang ringkasan dan kartu portofolio setelah unggah dari modal. */
    #[On('portfolio-uploaded')]
    public function refreshPortfolio(): void {}

    public function render(ProgressService $progress, AIAdapter $ai, CareerFeatureExtractor $career): View
    {
        $isStudent = auth()->user()->hasRole(Role::MAHASISWA);
        $profile = $isStudent ? AcademicProfile::query()->where('student_id', auth()->id())->first() : null;
        $lecturerId = $isStudent ? AdvisorAssignment::query()->where('student_id', auth()->id())->value('lecturer_id') : null;

        return view('advisor::livewire.dashboard', [
            // Early warning aktif milik mahasiswa ini saja (ADV-AC-11.1, 11.4).
            'warnings' => $isStudent
                ? EarlyWarning::query()->active()->where('student_id', auth()->id())->orderBy('type')->get()
                : collect(),
            'lecturer' => $lecturerId ? User::query()->find($lecturerId) : null,
            // Prediksi risiko studi Model A milik mahasiswa ini saja (C-3 T8); semester terbaru.
            'risk' => $isStudent
                ? StudyRiskPrediction::query()->where('student_id', auth()->id())->orderByDesc('semester')->first()
                : null,
            // Kartu ringkas Rekomendasi jalur (DEF-ADV-015); fallback aturan bila AI mati/gagal.
            'career' => $profile ? $ai->predictCareer($career->forProfile($profile)) : null,
            'isStudent' => $isStudent,
            'summary' => $isStudent ? $progress->forStudent((int) auth()->id()) : null,
            // Kartu Portofolio (prototipe dasbor): 3 dokumen terbaru milik mahasiswa ini saja (DEF-ADV-015:
            // kolom kanan 1/3 tetap seimbang; daftar lengkap di halaman Portofolio).
            'documents' => $isStudent
                ? PortfolioDocument::query()
                    ->whereIn('profile_id', AcademicProfile::query()->where('student_id', auth()->id())->select('id'))
                    ->latest()->limit(3)->get()
                : collect(),
            'lowGpaThreshold' => GradeScale::POINTS['C'],
        ]);
    }
}
