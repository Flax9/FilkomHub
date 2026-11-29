<?php

use App\Core\Models\Role;
use App\Modules\Portal\Http\Controllers\AttachmentController;
use App\Modules\Portal\Http\Controllers\CalendarIcsController;
use App\Modules\Portal\Http\Controllers\ServiceReportCsvController;
use App\Modules\Portal\Livewire\AnnouncementDetail;
use App\Modules\Portal\Livewire\AnnouncementManager;
use App\Modules\Portal\Livewire\Calendar;
use App\Modules\Portal\Livewire\Dashboard;
use App\Modules\Portal\Livewire\FaqDetail;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\KnowledgeBaseIndex;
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
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('dashboard');

Route::get('/pengumuman/{announcement}', AnnouncementDetail::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('announcements.show');

Route::get('/pengumuman/{announcement}/lampiran', [AttachmentController::class, 'downloadAnnouncement'])
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('announcements.attachment');

Route::get('/notifikasi', NotificationCenter::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('notifications');

Route::get('/preferensi-notifikasi', NotificationPreferences::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('preferences');

Route::get('/kelola/pengumuman', AnnouncementManager::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('manage.announcements');

Route::get('/kalender', Calendar::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('calendar');

Route::get('/kalender/{event}/ics', CalendarIcsController::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('calendar.ics');

Route::get('/bantuan', HelpCenter::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('help');

Route::get('/bantuan/basis-pengetahuan', KnowledgeBaseIndex::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('help.kb');

Route::get('/bantuan/faq/{faq}', FaqDetail::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('help.faq');

Route::get('/bantuan/faq/{faq}/lampiran', [AttachmentController::class, 'downloadFaqAttachment'])
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('help.faq.attachment');

Route::get('/tiket', TicketList::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('tickets.index');

Route::get('/tiket/baru', TicketCreate::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('tickets.create');

Route::get('/tiket/lampiran/{attachment}', [AttachmentController::class, 'downloadTicketAttachment'])
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('tickets.attachment');

Route::get('/tiket/{ticket}', TicketDetail::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('tickets.show');

Route::get('/kelola/antrean', TicketQueue::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('manage.queue');

Route::get('/kelola/triase', TicketTriage::class)
    ->middleware('role:admin_portal')
    ->name('manage.triage');

Route::get('/kelola/routing', RoutingAndFaqAdmin::class)
    ->middleware('role:admin_portal')
    ->name('manage.routing');

Route::get('/kelola/laporan', ServiceReport::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('manage.reports');

Route::get('/kelola/laporan/csv', ServiceReportCsvController::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('manage.reports.csv');
