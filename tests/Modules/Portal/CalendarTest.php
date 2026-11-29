<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Modules\Portal\Livewire\Calendar;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Services\CalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_kalender_terbuka_dan_filter_kategori_serta_mode_tampilan_berjalan(): void
    {
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $service = app(CalendarService::class);

        $service->createEvent($admin, [
            'title' => 'Seminar Karier BEM',
            'category' => 'LO/LSO',
            'location' => 'Ruang Seminar A2.5',
            'starts_at' => now()->addDays(2)->setTime(13, 0)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(2)->setTime(15, 0)->format('Y-m-d H:i:s'),
        ]);

        $service->createEvent($admin, [
            'title' => 'Ujian Akhir Semester',
            'category' => 'Akademik',
            'location' => 'Gedung F',
            'starts_at' => now()->addDays(3)->setTime(8, 0)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);

        $this->actingAs($mahasiswa)
            ->get('/portal/kalender')
            ->assertOk()
            ->assertSee('Seminar Karier BEM')
            ->assertSee('Ujian Akhir Semester');

        Livewire::actingAs($mahasiswa)
            ->test(Calendar::class)
            ->call('setCategory', 'LO/LSO')
            ->assertSee('Seminar Karier BEM')
            ->assertDontSee('Ujian Akhir Semester')
            ->call('setViewMode', 'mingguan')
            ->assertSee('Seminar Karier BEM')
            ->call('setViewMode', 'bulanan')
            ->assertSee('Seminar Karier BEM');
    }

    public function test_unduh_berkas_ics_memuat_judul_waktu_dan_lokasi(): void
    {
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);

        $event = app(CalendarService::class)->createEvent($admin, [
            'title' => 'Seminar Nasional Teknologi',
            'category' => 'Seminar',
            'location' => 'Aula Gedung F',
            'starts_at' => now()->addDays(4)->setTime(9, 0)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(4)->setTime(12, 0)->format('Y-m-d H:i:s'),
        ]);

        $response = $this->actingAs($mahasiswa)
            ->get(route('portal.calendar.ics', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

        $content = $response->getContent();
        $this->assertStringContainsString('SUMMARY:Seminar Nasional Teknologi', $content);
        $this->assertStringContainsString('LOCATION:Aula Gedung F', $content);
        $this->assertStringContainsString('BEGIN:VEVENT', $content);

        // Halaman kalender menampilkan tombol .ics sekaligus tombol Google Calendar berdampingan.
        $this->actingAs($mahasiswa)
            ->get('/portal/kalender')
            ->assertOk()
            ->assertSee(route('portal.calendar.ics', $event), false)
            ->assertSee('https://calendar.google.com/calendar/render?action=TEMPLATE', false)
            ->assertSee('Google Calendar');
    }

    public function test_pengingat_kegiatan_dikirim_sehari_sebelum_acara_dan_idempoten(): void
    {
        Mail::fake();
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $service = app(CalendarService::class);

        $tomorrowEvent = $service->createEvent($admin, [
            'title' => 'Kuliah Tamu Keamanan Siber',
            'category' => 'Seminar',
            'location' => 'F2.3',
            'starts_at' => now()->addHours(20)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addHours(22)->format('Y-m-d H:i:s'),
        ]);

        $nextWeekEvent = $service->createEvent($admin, [
            'title' => 'Workshop Minggu Depan',
            'category' => 'LO/LSO',
            'location' => 'G1.2',
            'starts_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(7)->addHours(2)->format('Y-m-d H:i:s'),
        ]);

        Livewire::actingAs($mahasiswa)
            ->test(Calendar::class)
            ->call('toggleReminder', $tomorrowEvent->id)
            ->call('toggleReminder', $nextWeekEvent->id);

        $this->artisan('portal:send-event-reminders')->assertSuccessful();

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $mahasiswa->id,
            'title' => 'Pengingat besok: Kuliah Tamu Keamanan Siber',
        ]);
        $this->assertDatabaseMissing('portal.notifications', [
            'user_id' => $mahasiswa->id,
            'title' => 'Pengingat besok: Workshop Minggu Depan',
        ]);

        // Menjalankan ulang perintah tidak boleh menggandakan notifikasi.
        $this->artisan('portal:send-event-reminders')->assertSuccessful();
        $this->assertSame(
            1,
            Notification::query()
                ->where('user_id', $mahasiswa->id)
                ->where('title', 'Pengingat besok: Kuliah Tamu Keamanan Siber')
                ->count(),
        );
    }

    public function test_pengelolaan_kegiatan_terbatas_pada_peran_berwenang_dan_pembatalan_mengirim_notifikasi(): void
    {
        Mail::fake();
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);

        // Mahasiswa biasa tidak boleh menambah kegiatan (HTTP 403).
        Livewire::actingAs($mahasiswa)
            ->test(Calendar::class)
            ->call('openCreateModal')
            ->assertForbidden();

        // Admin Portal menambah lalu mengubah dan membatalkan kegiatan.
        Livewire::actingAs($admin)
            ->test(Calendar::class)
            ->call('openCreateModal')
            ->set('title', 'Sosialisasi Skripsi')
            ->set('eventCategory', 'Akademik')
            ->set('location', 'Aula Gedung F')
            ->set('startsAt', now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'))
            ->call('saveEvent');

        $event = PortalEvent::query()->where('title', 'Sosialisasi Skripsi')->firstOrFail();

        app(CalendarService::class)->toggleReminder($event, $mahasiswa);

        Livewire::actingAs($admin)
            ->test(Calendar::class)
            ->call('openEditModal', $event->id)
            ->set('title', 'Sosialisasi Skripsi Revisi')
            ->call('saveEvent')
            ->call('cancelEvent', $event->id);

        $this->assertSame('Sosialisasi Skripsi Revisi', $event->fresh()->title);
        $this->assertSame(PortalEvent::STATUS_DIBATALKAN, $event->fresh()->status);

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $mahasiswa->id,
            'title' => 'Kegiatan dibatalkan: Sosialisasi Skripsi Revisi',
        ]);
        $this->assertDatabaseHas('portal.audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'event.cancelled',
            'object_type' => 'event',
        ]);
    }
}
