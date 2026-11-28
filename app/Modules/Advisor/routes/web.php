<?php

use App\Modules\Advisor\Livewire\Dashboard;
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
