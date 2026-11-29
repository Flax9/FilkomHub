<?php

namespace App\Modules\Facility;

use App\Core\Contracts\AcademicSystem;
use App\Core\Contracts\FacilityLinks;
use App\Core\Contracts\RoomSnapshotProvider;
use App\Core\Services\NavigationRegistry;
use App\Modules\Facility\Adapters\AkademikDummyAdapter;
use App\Modules\Facility\Console\ExpireBookings;
use App\Modules\Facility\Console\SendBookingReminders;
use App\Modules\Facility\Console\SyncClassSchedules;
use App\Modules\Facility\Http\Middleware\LogDeniedAccess;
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
use App\Modules\Facility\Services\FacilityLinkProvider;
use App\Modules\Facility\Services\RoomSnapshotService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Facility (FAC): cari & booking ruang, persetujuan, laporan kerusakan.
 * Pemilik schema `facility`. Tanpa QR check-in dan tanpa AI (batasan SRS).
 */
class FacilityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ganti dengan adapter API akademik asli bila sudah tersedia.
        $this->app->singleton(AcademicSystem::class, AkademikDummyAdapter::class);

        // Panel "Hari ini di FILKOM" di halaman masuk.
        $this->app->bind(RoomSnapshotProvider::class, RoomSnapshotService::class);

        // Tautan formulir Facility untuk helpdesk Portal (FAC-F-20).
        $this->app->bind(FacilityLinks::class, FacilityLinkProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'facility');
        Blade::anonymousComponentPath(__DIR__.'/resources/views/components', 'facility'); // <x-facility::dayline>

        // LogDeniedAccess mencatat percobaan akses di luar peran (403) ke audit Facility (FAC-AC-11.3).
        Route::middleware(['web', 'auth', LogDeniedAccess::class])
            ->prefix('facility')
            ->name('facility.')
            ->group(__DIR__.'/routes/web.php');

        Livewire::component('facility.room-search', RoomSearch::class);
        Livewire::component('facility.room-detail', RoomDetail::class);
        Livewire::component('facility.booking-form', BookingForm::class);
        Livewire::component('facility.booking-result', BookingResult::class);
        Livewire::component('facility.my-bookings', MyBookings::class);
        Livewire::component('facility.approval-queue', ApprovalQueue::class);
        Livewire::component('facility.room-management', RoomManagement::class);
        Livewire::component('facility.security-verification', SecurityVerification::class);
        Livewire::component('facility.damage-report', DamageReportPage::class);
        Livewire::component('facility.maintenance-queue', MaintenanceQueue::class);
        Livewire::component('facility.utilization-report', UtilizationReportPage::class);
        Livewire::component('facility.maintenance-page', MaintenancePage::class);

        if ($this->app->runningInConsole()) {
            $this->commands([SyncClassSchedules::class, ExpireBookings::class, SendBookingReminders::class]);
        }

        // Penjadwal (service `scheduler`): jadwal kuliah tersinkron paling lambat tiap jam (FAC-NF-11).
        // Masa kunci `withoutOverlapping` dibatasi (bawaan 24 jam): bila proses penjadwal mati di tengah
        // perintah, kunci yang tertinggal lepas sendiri dan perintah jalan lagi (DEF-05).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('facility:sync-class-schedules')->hourly()->withoutOverlapping(30);
            // Pengajuan yang tidak diputuskan sampai waktu mulai menjadi Kedaluwarsa (FAC-AC-04.4).
            $schedule->command('facility:expire-bookings')->everyMinute()->withoutOverlapping(5);
            // Pengingat 1 jam sebelum booking yang disetujui dimulai (FAC-F-19).
            $schedule->command('facility:send-reminders')->everyMinute()->withoutOverlapping(5);
        });

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Persetujuan booking',
            route: 'facility.approvals.index',
            icon: 'inbox',
            roles: FacilityAccess::ADMIN,
            active: 'facility.approvals.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Kelola ruang',
            route: 'facility.manage.index',
            icon: 'building-2',
            roles: FacilityAccess::ADMIN,
            active: 'facility.manage.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Verifikasi booking',
            route: 'facility.verify.index',
            icon: 'user-check',
            roles: FacilityAccess::KEAMANAN,
            active: 'facility.verify.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Ruang',
            route: 'facility.rooms.index',
            icon: 'door-open',
            roles: FacilityAccess::ALL,
            active: 'facility.rooms.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Booking saya',
            route: 'facility.bookings.index',
            icon: 'calendar-days',
            roles: FacilityAccess::PEMESAN,
            active: 'facility.bookings.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Antrean perbaikan',
            route: 'facility.maintenance.index',
            icon: 'inbox',
            roles: FacilityAccess::PEMELIHARAAN,
            active: 'facility.maintenance.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Jadwal perawatan',
            route: 'facility.upkeep.index',
            icon: 'calendar-clock',
            roles: FacilityAccess::ADMIN,
            active: 'facility.upkeep.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Laporan utilisasi',
            route: 'facility.reports.index',
            icon: 'hourglass',
            roles: FacilityAccess::LAPORAN,
            active: 'facility.reports.*',
        );

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Lapor kerusakan',
            route: 'facility.damage.index',
            icon: 'circle-alert',
            roles: FacilityAccess::PELAPOR,
            active: 'facility.damage.*',
        );
    }
}
