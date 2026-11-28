<?php

use App\Modules\Portal\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Prefix /portal, nama route portal.*, middleware web + auth (lihat PortalServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal,staf_ult,staf_akademik')
    ->name('dashboard');
