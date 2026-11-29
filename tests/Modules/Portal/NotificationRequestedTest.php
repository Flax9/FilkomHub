<?php

namespace Tests\Modules\Portal;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRequestedTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifikasi_dari_modul_lain_disimpan_portal(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        NotificationRequested::dispatch($user->id, 'facility', 'Booking disetujui', 'Booking F2.3 disetujui.', '/facility');

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $user->id,
            'source_module' => 'facility',
            'title' => 'Booking disetujui',
            'message' => 'Booking F2.3 disetujui.',
            'url' => '/facility',
            'read_at' => null,
        ]);
        $this->assertSame(1, app(NotificationInbox::class)->unreadCount($user->id));
    }

    public function test_event_berulang_dengan_kunci_sama_hanya_jadi_satu_notifikasi(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        for ($attempt = 1; $attempt <= 2; $attempt++) { // kirim ulang event yang sama
            NotificationRequested::dispatch(
                $user->id, 'facility', 'Booking disetujui', 'Booking F2.3 disetujui.', null,
                NotificationRequested::LEVEL_PENTING, 'facility:booking-approved:7:1',
            );
        }

        $this->assertDatabaseCount('portal.notifications', 1);
        $this->assertDatabaseHas('portal.notifications', [
            'idempotency_key' => 'facility:booking-approved:7:1',
            'level' => 'Penting',
        ]);
    }

    public function test_notifikasi_tampil_di_beranda_portal(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        NotificationRequested::dispatch($user->id, 'advisor', 'Early warning', 'IPK semester ini turun.');

        $this->actingAs($user)->get('/portal')->assertOk()->assertSee('Early warning');
    }

    public function test_eskalasi_advisor_menjadi_tiket_portal(): void
    {
        $student = $this->userWithRole(Role::MAHASISWA);

        EscalationTicketRequested::dispatch($student->id, 'Cuti akademik', 'Mohon arahan pengajuan cuti.');

        $this->assertDatabaseHas('portal.tickets', [
            'student_id' => $student->id,
            'source_module' => 'advisor',
            'topic' => 'Cuti akademik',
            'status' => 'Diajukan',
        ]);
    }
}
