<?php

use App\Core\Models\Role;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Http\Controllers\UtilizationExportController;
use App\Modules\Facility\Livewire\ApprovalQueue;
use App\Modules\Facility\Livewire\BookingForm;
use App\Modules\Facility\Livewire\BookingResult;
use App\Modules\Facility\Livewire\DamageReportPage;
use App\Modules\Facility\Livewire\MaintenancePage;
use App\Modules\Facility\Livewire\MaintenanceQueue;
use App\Modules\Facility\Livewire\MyBookings;
use App\Modules\Facility\Livewire\RoomDetail;
use App\Modules\Facility\Livewire\RoomManagement;
use App\Modules\Facility\Livewire\RoomSearch;
use App\Modules\Facility\Livewire\SecurityVerification;
use App\Modules\Facility\Livewire\UtilizationReportPage;
use Illuminate\Support\Facades\Route;

// Prefix /facility, nama route facility.*, middleware web + auth (lihat FacilityServiceProvider).
// Nama route alur booking memakai facility.rooms.* agar menu "Ruang" tetap aktif di langkah 1–3.

Route::middleware(FacilityAccess::middleware(FacilityAccess::ALL))->group(function () {
    // Halaman awal Facility per peran: admin ke antrean persetujuan, keamanan ke verifikasi, lainnya ke Cari ruang.
    Route::get('/', fn () => redirect()->route(match (true) {
        auth()->user()->hasRole(...FacilityAccess::ADMIN) => 'facility.approvals.index',
        auth()->user()->hasRole(...FacilityAccess::KEAMANAN) => 'facility.verify.index',
        auth()->user()->hasRole(...FacilityAccess::PEMELIHARAAN) => 'facility.maintenance.index',
        auth()->user()->hasRole(Role::PIMPINAN) => 'facility.reports.index',
        default => 'facility.rooms.index',
    }))->name('dashboard');

    Route::get('/ruang', RoomSearch::class)->name('rooms.index');          // SCR-12
    Route::get('/ruang/{room}', RoomDetail::class)->name('rooms.show');    // SCR-13
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::PEMESAN))->group(function () {
    // Kontrak URL untuk Portal (FAC-F-20): /facility/booking/baru?ruang=F2.3
    Route::get('/booking/baru', BookingForm::class)->name('rooms.book');                            // SCR-14
    Route::get('/booking/{booking:code}/selesai', BookingResult::class)->name('rooms.booked');       // SCR-15
    Route::get('/booking', MyBookings::class)->name('bookings.index');                               // SCR-16
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::PELAPOR))->group(function () {
    // Kontrak URL untuk Portal (FAC-F-20): /facility/kerusakan?ruang=F2.3
    Route::get('/kerusakan', DamageReportPage::class)->name('damage.index');                         // FAC-F-13
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::PEMELIHARAAN))->group(function () {
    Route::get('/pemeliharaan', MaintenanceQueue::class)->name('maintenance.index');                 // FAC-UC-14
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::LAPORAN))->group(function () {
    Route::get('/laporan', UtilizationReportPage::class)->name('reports.index');                     // FAC-F-15
    Route::get('/laporan/unduh/{format}', UtilizationExportController::class)->name('reports.export'); // CSV/XLSX
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::KEAMANAN))->group(function () {
    Route::get('/verifikasi', SecurityVerification::class)->name('verify.index');                    // FAC-F-12
});

Route::middleware(FacilityAccess::middleware(FacilityAccess::ADMIN))->group(function () {
    Route::get('/persetujuan', ApprovalQueue::class)->name('approvals.index');                       // SCR-17
    Route::get('/kelola-ruang', RoomManagement::class)->name('manage.index');                        // SCR-18
    Route::get('/perawatan', MaintenancePage::class)->name('upkeep.index');                          // FAC-F-14
});
