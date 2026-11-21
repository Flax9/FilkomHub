<?php

/*
| Rute modul Portal (middleware web + auth, prefix nama "portal.").
| Layar yang belum diimplementasikan memakai view "placeholder" dengan rujukan FR/UC.
*/

use App\Modules\Portal\Presentation\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::view('/beranda', 'placeholder', [
    'title' => 'Beranda', 'module' => 'Portal',
    'sub' => 'Pengumuman sesuai prodi dan angkatan Anda; pengumuman Wajib di urutan teratas.',
    'refs' => 'POR-F-05, POR-F-08, POR-UC-01',
])->name('beranda');

Route::view('/kalender', 'placeholder', [
    'title' => 'Kalender kegiatan', 'module' => 'Portal',
    'refs' => 'POR-F-09, POR-F-11, POR-F-12, POR-UC-02',
])->name('kalender');

Route::view('/bantuan', 'placeholder', [
    'title' => 'Bantuan', 'module' => 'Portal',
    'sub' => 'Chatbot FAQ, ajukan tiket, dan tiket saya.',
    'refs' => 'POR-F-18 s.d. F-30, POR-UC-05 s.d. UC-08',
])->name('bantuan');

Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi');
Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.baca-semua');
Route::get('/notifikasi/{id}/buka', [NotificationController::class, 'open'])->whereNumber('id')->name('notifikasi.buka');

Route::view('/notifikasi/preferensi', 'placeholder', [
    'title' => 'Preferensi notifikasi', 'module' => 'Portal',
    'refs' => 'POR-F-16, POR-UC-04',
])->name('preferensi');

Route::view('/penerbit', 'placeholder', [
    'title' => 'Buat pengumuman', 'module' => 'Portal',
    'refs' => 'POR-F-01 s.d. F-07, POR-UC-09, UC-10',
])->middleware('role:penerbit')->name('penerbit');

Route::view('/antrean-tiket', 'placeholder', [
    'title' => 'Antrean tiket', 'module' => 'Portal',
    'refs' => 'POR-F-20, F-21, F-26, F-27, POR-UC-14',
])->middleware('role:petugas')->name('antrean');

Route::view('/admin/triase', 'placeholder', [
    'title' => 'Triase tiket', 'module' => 'Portal',
    'refs' => 'POR-F-28',
])->middleware('role:admin_portal')->name('triase');

Route::view('/admin/routing', 'placeholder', [
    'title' => 'Routing & SLA', 'module' => 'Portal',
    'refs' => 'POR-F-25, F-31, F-32, F-36, F-37, POR-UC-12',
])->middleware('role:admin_portal')->name('routing');
