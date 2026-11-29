<?php

use App\Core\Models\Role;
use App\Modules\Advisor\AdvisorAccess;
use App\Modules\Advisor\Http\Controllers\PortfolioFileController;
use App\Modules\Advisor\Http\Controllers\StudySummaryController;
use App\Modules\Advisor\Livewire\Dashboard;
use App\Modules\Advisor\Livewire\EscalationPage;
use App\Modules\Advisor\Livewire\PortfolioPage;
use App\Modules\Advisor\Livewire\PortfolioVerificationQueue;
use App\Modules\Advisor\Livewire\RecommendationPage;
use App\Modules\Advisor\Livewire\RegulationPage;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Livewire\SupervisionDetail;
use App\Modules\Advisor\Livewire\SupervisionList;
use Illuminate\Support\Facades\Route;

// Prefix /advisor, nama route advisor.*, middleware web + auth (lihat AdvisorServiceProvider).
// Peran mahasiswa = AdvisorAccess::MAHASISWA (mahasiswa + pengurus organisasi, A-2).

Route::get('/', Dashboard::class)
    ->middleware(AdvisorAccess::middleware([...AdvisorAccess::MAHASISWA, Role::DOSEN]))
    ->name('dashboard');

Route::get('/rencana-studi', StudyPlanPage::class)
    ->middleware(AdvisorAccess::middleware(AdvisorAccess::MAHASISWA))
    ->name('plan');

// Dosen PA: hanya mahasiswa bimbingan (dicek di SupervisionService).
Route::get('/bimbingan', SupervisionList::class)
    ->middleware('role:dosen')
    ->name('supervision');

Route::get('/bimbingan/{student}', SupervisionDetail::class)
    ->whereNumber('student')
    ->middleware('role:dosen')
    ->name('supervision.show');

Route::get('/regulasi', RegulationPage::class)
    ->middleware('role:staf_akademik')
    ->name('regulation');

// Portofolio (ADV-F-08): mahasiswa mengunggah, Staf ULT memverifikasi.
Route::get('/portofolio', PortfolioPage::class)
    ->middleware(AdvisorAccess::middleware(AdvisorAccess::MAHASISWA))
    ->name('portfolio');

Route::get('/verifikasi-portofolio', PortfolioVerificationQueue::class)
    ->middleware('role:staf_ult')
    ->name('portfolio.verification');

// Pemilik dokumen dan Dosen PA pembimbingnya dicek di controller (PLT-NF-05).
Route::get('/portofolio/{document}/berkas', PortfolioFileController::class)
    ->whereNumber('document')
    ->middleware(AdvisorAccess::middleware([...AdvisorAccess::MAHASISWA, Role::DOSEN, Role::STAF_ULT]))
    ->name('portfolio.file');

// Rekomendasi jalur karier dan mata kuliah pilihan (C-3 T10, ADV-F-05): hanya data mahasiswa sendiri.
Route::get('/rekomendasi', RecommendationPage::class)
    ->middleware(AdvisorAccess::middleware(AdvisorAccess::MAHASISWA))
    ->name('recommendation');

// Eskalasi kasus ke Dosen PA atau helpdesk POR (ADV-F-07): hanya kasus milik mahasiswa sendiri.
Route::get('/eskalasi', EscalationPage::class)
    ->middleware(AdvisorAccess::middleware(AdvisorAccess::MAHASISWA))
    ->name('escalation');

// Ringkasan studi PDF berlabel dokumen tidak resmi (ADV-F-11). Pemilik data atau Dosen PA
// pembimbingnya (dicek di StudySummaryService, penolakan dicatat; ADV-AC-04.3).
Route::get('/ringkasan-studi/{student}', StudySummaryController::class)
    ->whereNumber('student')
    ->middleware(AdvisorAccess::middleware([...AdvisorAccess::MAHASISWA, Role::DOSEN]))
    ->name('summary.pdf');
