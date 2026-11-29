<?php

use App\Modules\Advisor\Http\Controllers\PortfolioFileController;
use App\Modules\Advisor\Livewire\Dashboard;
use App\Modules\Advisor\Livewire\PortfolioPage;
use App\Modules\Advisor\Livewire\PortfolioVerificationQueue;
use App\Modules\Advisor\Livewire\RecommendationPage;
use App\Modules\Advisor\Livewire\RegulationPage;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Livewire\SupervisionDetail;
use App\Modules\Advisor\Livewire\SupervisionList;
use Illuminate\Support\Facades\Route;

// Prefix /advisor, nama route advisor.*, middleware web + auth (lihat AdvisorServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:mahasiswa,dosen')
    ->name('dashboard');

Route::get('/rencana-studi', StudyPlanPage::class)
    ->middleware('role:mahasiswa')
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
    ->middleware('role:mahasiswa')
    ->name('portfolio');

Route::get('/verifikasi-portofolio', PortfolioVerificationQueue::class)
    ->middleware('role:staf_ult')
    ->name('portfolio.verification');

// Pemilik dokumen dan Dosen PA pembimbingnya dicek di controller (PLT-NF-05).
Route::get('/portofolio/{document}/berkas', PortfolioFileController::class)
    ->whereNumber('document')
    ->middleware('role:mahasiswa,dosen,staf_ult')
    ->name('portfolio.file');

// Rekomendasi jalur karier dan mata kuliah pilihan (C-3 T10, ADV-F-05): hanya data mahasiswa sendiri.
Route::get('/rekomendasi', RecommendationPage::class)
    ->middleware('role:mahasiswa')
    ->name('recommendation');
