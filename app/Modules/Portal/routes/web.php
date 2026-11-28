<?php

use App\Modules\Portal\Http\Controllers\AttachmentController;
use App\Modules\Portal\Http\Controllers\CalendarIcsController;
use App\Modules\Portal\Http\Controllers\ServiceReportCsvController;
use App\Modules\Portal\Livewire\AnnouncementDetail;
use App\Modules\Portal\Livewire\AnnouncementManager;
use App\Modules\Portal\Livewire\Calendar;
use App\Modules\Portal\Livewire\Dashboard;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\NotificationCenter;
use App\Modules\Portal\Livewire\NotificationPreferences;
use App\Modules\Portal\Livewire\RoutingAndFaqAdmin;
use App\Modules\Portal\Livewire\ServiceReport;
use App\Modules\Portal\Livewire\TicketCreate;
use App\Modules\Portal\Livewire\TicketDetail;
use App\Modules\Portal\Livewire\TicketList;
use App\Modules\Portal\Livewire\TicketQueue;
use App\Modules\Portal\Livewire\TicketTriage;
use Illuminate\Support\Facades\Route;

// Prefix /portal, nama route portal.*, middleware web + auth (lihat PortalServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('dashboard');

Route::get('/pengumuman/{announcement}', AnnouncementDetail::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('announcements.show');

Route::get('/pengumuman/{announcement}/lampiran', [AttachmentController::class, 'downloadAnnouncement'])
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('announcements.attachment');

Route::get('/notifikasi', NotificationCenter::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('notifications');

Route::get('/preferensi-notifikasi', NotificationPreferences::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('preferences');

Route::get('/kelola/pengumuman', AnnouncementManager::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('manage.announcements');

Route::get('/kalender', Calendar::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('calendar');

Route::get('/kalender/{event}/ics', CalendarIcsController::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('calendar.ics');

Route::get('/bantuan', HelpCenter::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('help');

Route::get('/tiket', TicketList::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('tickets.index');

Route::get('/tiket/baru', TicketCreate::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('tickets.create');

Route::get('/tiket/lampiran/{attachment}', [AttachmentController::class, 'downloadTicketAttachment'])
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('tickets.attachment');

Route::get('/tiket/{ticket}', TicketDetail::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('tickets.show');

Route::get('/kelola/antrean', TicketQueue::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('manage.queue');

Route::get('/kelola/triase', TicketTriage::class)
    ->middleware('role:admin_portal')
    ->name('manage.triage');

Route::get('/kelola/routing', RoutingAndFaqAdmin::class)
    ->middleware('role:admin_portal')
    ->name('manage.routing');

Route::get('/kelola/laporan', ServiceReport::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('manage.reports');

Route::get('/kelola/laporan/csv', ServiceReportCsvController::class)
    ->middleware('role:mahasiswa,dosen,admin_fasilitas,admin_portal')
    ->name('manage.reports.csv');
