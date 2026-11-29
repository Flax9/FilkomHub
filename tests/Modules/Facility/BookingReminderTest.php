<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengingat 1 jam sebelum mulai (FAC-F-19, FAC-AC-03.2, FAC-NF-11).
 * Hari uji: Senin 30 Nov 2026; booking Rani di F2.3 pukul 13.00–15.00 (Disetujui).
 */
class BookingReminderTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));
        $this->seed(FacilitySeeder::class);
        $this->booking = app(BookingService::class)->submit(
            $this->userWithRole(Role::MAHASISWA),
            Room::query()->where('code', 'F2.3')->firstOrFail(),
            new BookingRequest('Belajar kelompok', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings('2026-11-30', '13:00', '15:00'), 12, 'Rani'),
        );
    }

    public function test_pengingat_dikirim_satu_jam_sebelum_mulai_dengan_ruang_waktu_dan_tautan(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 11:59'));
        $this->artisan('facility:send-reminders')->expectsOutput('0 pengingat dikirim.');

        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00'));
        $this->artisan('facility:send-reminders')->expectsOutput('1 pengingat dikirim.')->assertSuccessful();

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $this->booking->user_id,
            'level' => 'Info',
            'title' => 'Pengingat: Belajar kelompok mulai pukul 13.00',
            'message' => 'F2.3 Ruang Kelas, Sen, 30 Nov 2026, 13.00–15.00. Batalkan dari Booking saya bila ruang tidak jadi dipakai.',
            'url' => route('facility.bookings.index', ['booking' => $this->booking->code]),
            'idempotency_key' => "facility:booking-reminder:{$this->booking->id}:202611301300",
        ]);
        $this->assertNotNull($this->booking->fresh()->reminder_sent_at);
    }

    public function test_pengingat_tidak_dikirim_dua_kali(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:10'));
        $this->artisan('facility:send-reminders');
        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:11'));
        $this->artisan('facility:send-reminders')->expectsOutput('0 pengingat dikirim.');

        $this->assertSame(1, $this->reminderCount());
    }

    public function test_booking_menunggu_atau_dibatalkan_tidak_diingatkan(): void
    {
        $this->booking->update(['status' => Booking::STATUS_DIAJUKAN]);
        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:30'));
        $this->artisan('facility:send-reminders')->expectsOutput('0 pengingat dikirim.');

        $this->booking->update(['status' => Booking::STATUS_DIBATALKAN]);
        $this->artisan('facility:send-reminders')->expectsOutput('0 pengingat dikirim.');
    }

    public function test_booking_yang_sudah_dimulai_tidak_diingatkan(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 13:05'));
        $this->artisan('facility:send-reminders')->expectsOutput('0 pengingat dikirim.');
    }

    public function test_ubah_waktu_menghasilkan_pengingat_baru_untuk_waktu_baru(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:30'));
        $this->artisan('facility:send-reminders'); // pengingat untuk 13.00

        $user = $this->booking->user_id;
        app(BookingService::class)->reschedule(User::query()->findOrFail($user), $this->booking->fresh(),
            TimeSlot::fromStrings('2026-11-30', '15:00', '17:00'));

        $this->assertNull($this->booking->fresh()->reminder_sent_at, 'Penanda pengingat direset');
        $this->travelTo(CarbonImmutable::parse('2026-11-30 14:00'));
        $this->artisan('facility:send-reminders')->expectsOutput('1 pengingat dikirim.');
        $this->assertSame(2, $this->reminderCount());
        $this->assertDatabaseHas('portal.notifications', ['title' => 'Pengingat: Belajar kelompok mulai pukul 15.00']);
    }

    public function test_pengingat_terjadwal_tiap_menit(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('facility:send-reminders');
    }

    private function reminderCount(): int
    {
        return DB::table('portal.notifications')->where('idempotency_key', 'like', 'facility:booking-reminder:%')->count();
    }
}
