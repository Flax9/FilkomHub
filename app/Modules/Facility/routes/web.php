<?php

/*
| Rute modul Facility (prefix URL /ruang, prefix nama "facility.").
| facility.booking dan facility.kerusakan adalah tujuan tautan dari helpdesk Portal
| (POR-F-38, FAC-F-20): Portal memanggilnya sebagai URL, bukan pemanggilan kode.
*/

use Illuminate\Support\Facades\Route;

Route::view('/', 'placeholder', [
    'title' => 'Cari ruang', 'module' => 'Facility',
    'sub' => 'Cari ruang FILKOM berdasarkan jenis, kapasitas, fasilitas, dan waktu; lihat ketersediaan real-time.',
    'refs' => 'FAC-F-01, FAC-F-02, FAC-UC-01, UC-02',
])->middleware('role:mahasiswa,dosen,lolso')->name('ruang');

Route::view('/booking/baru', 'placeholder', [
    'title' => 'Formulir booking', 'module' => 'Facility',
    'refs' => 'FAC-F-03, F-04, F-08, FAC-UC-03, UC-05, UC-08',
])->middleware('role:mahasiswa,dosen,lolso')->name('booking');

Route::view('/kerusakan/baru', 'placeholder', [
    'title' => 'Lapor kerusakan', 'module' => 'Facility',
    'refs' => 'FAC-F-13, FAC-UC-13',
])->name('kerusakan');

Route::view('/persetujuan', 'placeholder', [
    'title' => 'Persetujuan booking', 'module' => 'Facility',
    'refs' => 'FAC-F-07, FAC-UC-07',
])->middleware('role:admin_sarpras,admin_lab')->name('persetujuan');

Route::view('/kelola', 'placeholder', [
    'title' => 'Kelola ruang', 'module' => 'Facility',
    'refs' => 'FAC-F-09, FAC-UC-09',
])->middleware('role:admin_sarpras,admin_lab')->name('kelola');
