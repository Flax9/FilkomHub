<?php

namespace Tests\Modules\Portal;

use App\Core\Contracts\NotificationInbox;
use App\Core\Models\Role;
use App\Modules\Portal\Jobs\DeliverNotificationEmailJob;
use App\Modules\Portal\Livewire\NotificationCenter;
use App\Modules\Portal\Livewire\NotificationPreferences;
use App\Modules\Portal\Mail\PortalNotificationMail;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\NotificationDelivery;
use App\Modules\Portal\Services\NotificationPreferenceService;
use App\Modules\Portal\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusat_notifikasi_dan_idempotensi_event(): void
    {
        Mail::fake();
        $user = $this->userWithRole(Role::MAHASISWA);
        $service = app(NotificationService::class);

        $first = $service->create(
            userId: $user->id,
            sourceModule: 'facility',
            title: 'Peminjaman disetujui',
            message: 'Booking F2.3 disetujui.',
            url: '/facility',
            level: 'Penting',
            category: 'Booking ruang',
            idempotencyKey: 'fac:booking:101:approved',
        );

        $duplicate = $service->create(
            userId: $user->id,
            sourceModule: 'facility',
            title: 'Peminjaman disetujui',
            message: 'Booking F2.3 disetujui.',
            url: '/facility',
            level: 'Penting',
            category: 'Booking ruang',
            idempotencyKey: 'fac:booking:101:approved',
        );

        $this->assertSame($first->id, $duplicate->id);
        $this->assertSame(1, app(NotificationInbox::class)->unreadCount($user->id));

        $this->actingAs($user)
            ->get('/portal/notifikasi')
            ->assertOk()
            ->assertSee('Peminjaman disetujui')
            ->assertSee('Facility')
            ->assertSee('Penting');

        Mail::assertSent(PortalNotificationMail::class, 1);

        Livewire::actingAs($user)
            ->test(NotificationCenter::class)
            ->call('openNotification', $first->id)
            ->assertRedirect('/facility');

        $this->assertSame(0, app(NotificationInbox::class)->unreadCount($user->id));
    }

    public function test_tandai_semua_dibaca_dan_isolasi_pengguna(): void
    {
        Mail::fake();
        $userA = $this->userWithRole(Role::MAHASISWA);
        $userB = $this->userWithRole(Role::MAHASISWA);
        $service = app(NotificationService::class);

        $nA = $service->create($userA->id, 'portal', 'Notif A', 'Isi A');
        $nB = $service->create($userB->id, 'portal', 'Notif B', 'Isi B');

        // User A tidak bisa menandai notifikasi User B.
        Livewire::actingAs($userA)
            ->test(NotificationCenter::class)
            ->call('openNotification', $nB->id);

        $this->assertNull($nB->fresh()->read_at);

        Livewire::actingAs($userA)
            ->test(NotificationCenter::class)
            ->call('markAllRead');

        $this->assertNotNull($nA->fresh()->read_at);
        $this->assertNull($nB->fresh()->read_at);
    }

    public function test_preferensi_mematikan_email_kategori_opsional_dan_mengunci_penting(): void
    {
        Mail::fake();
        $user = $this->userWithRole(Role::MAHASISWA);
        $service = app(NotificationService::class);

        Livewire::actingAs($user)
            ->test(NotificationPreferences::class)
            ->call('toggleEmail', 'Kegiatan LO/LSO', false);

        $this->assertFalse(app(NotificationPreferenceService::class)->emailPreferenceFor($user->id, 'Kegiatan LO/LSO'));

        $service->create(
            userId: $user->id,
            sourceModule: 'portal',
            title: 'Info Seminar',
            message: 'Kegiatan baru.',
            level: 'Info',
            category: 'Kegiatan LO/LSO',
        );

        Mail::assertNothingSent();

        // Notifikasi Penting tetap mengirim email walaupun email kategori dimatikan.
        $service->create(
            userId: $user->id,
            sourceModule: 'facility',
            title: 'Booking ditolak',
            message: 'Ruang dipakai kuliah.',
            level: 'Penting',
            category: 'Kegiatan LO/LSO',
        );

        Mail::assertSent(PortalNotificationMail::class, 1);
    }

    public function test_kegagalan_smtp_dicatat_dan_status_gagal_setelah_tiga_percobaan(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        $notification = Notification::query()->create([
            'user_id' => $user->id,
            'source_module' => 'portal',
            'title' => 'Uji Retry SMTP',
            'message' => 'Pesan uji',
            'level' => 'Penting',
            'category' => 'Pengumuman Wajib',
        ]);

        $delivery = NotificationDelivery::query()->create([
            'notification_id' => $notification->id,
            'user_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_EMAIL,
            'status' => NotificationDelivery::STATUS_ANTRE,
            'attempts' => 0,
        ]);

        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP connection refused'));

        for ($i = 1; $i <= 3; $i++) {
            try {
                (new DeliverNotificationEmailJob($delivery->id))->handle();
                $this->fail('Seharusnya melempar RuntimeException');
            } catch (RuntimeException) {
                // Diharapkan gagal untuk mensimulasikan retry.
            }
        }

        $delivery->refresh();
        $this->assertSame(3, $delivery->attempts);
        $this->assertSame(NotificationDelivery::STATUS_GAGAL, $delivery->status);
        $this->assertStringContainsString('SMTP connection refused', (string) $delivery->last_error);
    }
}
