<?php

use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Prefix /facility, nama route facility.*, middleware web + auth (lihat FacilityServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware(FacilityAccess::middleware(FacilityAccess::ALL))
    ->name('dashboard');
