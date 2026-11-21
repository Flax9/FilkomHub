<?php

/* Rute modul Advisor (prefix URL /akademik, prefix nama "advisor."). */

use Illuminate\Support\Facades\Route;

Route::view('/', 'placeholder', [
    'title' => 'Dasbor studi', 'module' => 'Advisor',
    'sub' => 'IPK, SKS lulus terhadap syarat, pemenuhan SKM, dan prasyarat yang belum terpenuhi.',
    'refs' => 'ADV-F-02, F-03, ADV-UC-02',
])->middleware('role:mahasiswa')->name('akademik');

Route::view('/rencana-studi', 'placeholder', [
    'title' => 'Rencana studi', 'module' => 'Advisor',
    'refs' => 'ADV-F-04, ADV-NF-04, ADV-UC-04',
])->middleware('role:mahasiswa')->name('rencana');

Route::view('/bimbingan', 'placeholder', [
    'title' => 'Mahasiswa bimbingan', 'module' => 'Advisor',
    'refs' => 'ADV-F-04, F-05, ADV-UC-06',
])->middleware('role:dosen_pa')->name('bimbingan');

Route::view('/regulasi', 'placeholder', [
    'title' => 'Parameter regulasi', 'module' => 'Advisor',
    'refs' => 'ADV-F-13, ADV-UC-10',
])->middleware('role:staf_akademik')->name('regulasi');
