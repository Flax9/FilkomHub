<?php

use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Livewire\RoomDetail;
use App\Modules\Facility\Livewire\RoomSearch;
use Illuminate\Support\Facades\Route;

// Prefix /facility, nama route facility.*, middleware web + auth (lihat FacilityServiceProvider).

Route::middleware(FacilityAccess::middleware(FacilityAccess::ALL))->group(function () {
    // Halaman awal Facility. Nanti diarahkan per peran (admin -> antrean persetujuan, dst.).
    Route::redirect('/', '/facility/ruang')->name('dashboard');

    Route::get('/ruang', RoomSearch::class)->name('rooms.index');          // SCR-12
    Route::get('/ruang/{room}', RoomDetail::class)->name('rooms.show');    // SCR-13
});
