<?php

namespace Tests\Modules\Facility;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

/**
 * FAC-AC-03.4: Portal tidak dapat dihubungi saat FAC mengirim event. Kegagalan dicatat di log,
 * event dicoba ulang, dan status booking tidak berubah.
 *
 * Penyimpanan notifikasi di Portal berjalan sebagai pendengar antrean (`ShouldQueue`, setelah
 * commit). Portal yang tidak terjangkau disimulasikan dengan pendengar antrean yang selalu gagal,
 * lalu worker dijalankan dengan aturan yang sama seperti service `queue` (`--tries=3`).
 * Butuh Redis (service `redis` di Docker).
 */
class NotificationDeliveryFailureTest extends TestCase
{
    use RefreshDatabase;

    private const QUEUE = 'uji-fac-ac-03-4';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));
        $this->seed(FacilitySeeder::class);
        PortalTidakTerjangkau::$attempts = 0;
    }

    public function test_notifikasi_ke_portal_lewat_antrean_sehingga_booking_tidak_menunggu_portal(): void
    {
        Queue::fake();

        $booking = $this->submit();

        $this->assertSame(Booking::STATUS_DISETUJUI, $booking->fresh()->status);
        Queue::assertPushed(CallQueuedListener::class, fn (CallQueuedListener $job) => $job->data[0] instanceof NotificationRequested
            && $job->data[0]->source_module === 'facility'
            && $job->data[0]->user_id === $booking->user_id);
    }

    public function test_portal_tidak_terjangkau_dicatat_dicoba_ulang_dan_status_booking_tetap(): void
    {
        Exceptions::fake();
        Event::listen(NotificationRequested::class, PortalTidakTerjangkau::class);
        Queue::connection('redis')->clear(self::QUEUE);

        $booking = $this->submit();

        try {
            $this->artisan('queue:work', [
                'connection' => 'redis', '--queue' => self::QUEUE, '--tries' => 3, '--backoff' => 0,
                '--stop-when-empty' => true, '--max-time' => 30,
            ])->assertSuccessful();
        } finally {
            Queue::connection('redis')->clear(self::QUEUE);
        }

        // Dicoba ulang sampai batas percobaan, setiap kegagalan dilaporkan ke log.
        $this->assertSame(3, PortalTidakTerjangkau::$attempts);
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'Portal tidak dapat dihubungi');
        // Setelah percobaan habis, event tersimpan di core.failed_jobs dan bisa dikirim ulang (queue:retry).
        $this->assertSame(1, DB::table('core.failed_jobs')->where('payload', 'like', '%PortalTidakTerjangkau%')->count());
        // Status booking tidak berubah oleh kegagalan pengiriman.
        $this->assertSame(Booking::STATUS_DISETUJUI, $booking->fresh()->status);
    }

    private function submit(): Booking
    {
        return app(BookingService::class)->submit(
            $this->userWithRole(Role::MAHASISWA),
            Room::query()->where('code', 'F2.3')->firstOrFail(),
            new BookingRequest('Belajar kelompok', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings('2026-11-30', '13:00', '15:00'), 12, 'Rani'),
        );
    }
}

/** Pengganti Portal yang sedang tidak dapat dihubungi. */
class PortalTidakTerjangkau implements ShouldQueue
{
    public static int $attempts = 0;

    public string $connection = 'redis';

    public string $queue = 'uji-fac-ac-03-4';

    public bool $afterCommit = true;

    public function handle(NotificationRequested $event): void
    {
        self::$attempts++;

        throw new RuntimeException('Portal tidak dapat dihubungi');
    }
}
