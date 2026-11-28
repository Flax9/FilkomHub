<?php

use App\Modules\Advisor\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Prefix /advisor, nama route advisor.*, middleware web + auth (lihat AdvisorServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:mahasiswa,dosen')
    ->name('dashboard');
