<?php

use App\Modules\Facility\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Prefix /facility, nama route facility.*, middleware web + auth (lihat FacilityServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas')
    ->name('dashboard');
