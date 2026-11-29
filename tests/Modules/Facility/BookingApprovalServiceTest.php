<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingApprovalService;
use App\Modules\Facility\Services\BookingRejected;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Persetujuan admin (FAC-F-07; FAC-AC-04.1 s.d. 04.4, 14.3; keputusan KD-01 s.d. KD-03).
 *
 * Data seeder (hari ini = Sabtu 28 Nov 2026):
 * - BK-DEMO-0003 A2.5 (Sarpras) Senin 30 Nov 13.00–15.30, Arif, non-akademik, Diajukan
 * - BK-DEMO-0004 G1.4 (Lab) Rabu 2 Des 10.00–12.00, Budi, akademik, Diajukan
 * - BK-DEMO-0005 G1.4 (Lab) Rabu 2 Des 10.00–12.00, Arif, non-akademik, Diajukan (bentrok dengan 0004)
 */
class BookingApprovalServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingApprovalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
        $this->service = app(BookingApprovalService::class);
    }

    public function test_antrean_hanya_berisi_ruang_unit_admin(): void // AC-04.2
    {
        $lab = $this->codes($this->service->queue($this->admin('lab')));
        $sarpras = $this->codes($this->service->queue($this->admin('sarpras')));

        $this->assertSame(['BK-DEMO-0004', 'BK-DEMO-0005'], $lab);
        $this->assertSame(['BK-DEMO-0003'], $sarpras);
    }

    public function test_pengajuan_bentrok_ditandai_dan_akademik_diprioritaskan(): void // AC-14.3, KD-02
    {
        $queue = $this->service->queue($this->admin('lab'))->values();

        $this->assertSame('BK-DEMO-0004', $queue[0]['booking']->code, 'Akademik tampil lebih dulu di kelompok bentrok');
        $this->assertTrue($queue[0]['clash']);
        $this->assertTrue($queue[0]['priority']);
        $this->assertTrue($queue[1]['clash']);
        $this->assertFalse($queue[1]['priority']);
    }

    public function test_pengajuan_tanpa_bentrok_tidak_diberi_tanda(): void
    {
        $row = $this->service->queue($this->admin('sarpras'))->first();

        $this->assertFalse($row['clash']);
        $this->assertFalse($row['priority']);
    }

    public function test_setujui_mengotomatiskan_penolakan_pengajuan_yang_bentrok(): void // AC-04.3, KD-03
    {
        $admin = $this->admin('lab');

        $rejected = $this->service->approve($admin, $this->booking('BK-DEMO-0004'));

        $approved = $this->booking('BK-DEMO-0004');
        $other = $this->booking('BK-DEMO-0005');
        $this->assertSame(Booking::STATUS_DISETUJUI, $approved->status);
        $this->assertSame($admin->id, $approved->decided_by);
        $this->assertNotNull($approved->decided_at);
        $this->assertSame(['BK-DEMO-0005'], array_map(fn (Booking $b) => $b->code, $rejected));
        $this->assertSame(Booking::STATUS_DITOLAK, $other->status);
        $this->assertSame(BookingApprovalService::AUTO_REJECT_REASON, $other->rejection_reason);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.approve', 'object_id' => (string) $approved->id, 'actor_user_id' => $admin->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.auto_reject', 'object_id' => (string) $other->id]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $approved->user_id, 'level' => 'Penting', 'title' => 'Booking disetujui: Praktikum Pengganti Struktur Data']);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $other->user_id, 'level' => 'Penting', 'title' => 'Booking ditolak: Pelatihan Git untuk Pengurus']);
    }

    public function test_tolak_wajib_beralasan_dan_alasan_dikirim_ke_pemesan(): void // AC-04.3
    {
        $admin = $this->admin('sarpras');

        try {
            $this->service->reject($admin, $this->booking('BK-DEMO-0003'), '  ');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (BookingRejected $e) {
            $this->assertArrayHasKey('reason', $e->errors);
        }

        $this->service->reject($admin, $this->booking('BK-DEMO-0003'), 'Ruang dipakai rapat pimpinan.');

        $booking = $this->booking('BK-DEMO-0003');
        $this->assertSame(Booking::STATUS_DITOLAK, $booking->status);
        $this->assertSame('Ruang dipakai rapat pimpinan.', $booking->rejection_reason);
        $this->assertDatabaseHas('facility.booking_status_histories', ['booking_id' => $booking->id, 'status' => 'Ditolak', 'reason' => 'Ruang dipakai rapat pimpinan.', 'actor_user_id' => $admin->id]);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $booking->user_id, 'level' => 'Penting',
            'message' => 'A2.5 Ruang Seminar, Sen, 30 Nov 2026, 13.00–15.30. Alasan: Ruang dipakai rapat pimpinan.',
        ]);
    }

    public function test_admin_unit_lain_tidak_boleh_memutuskan(): void // AC-04.2
    {
        $this->expectException(AuthorizationException::class);
        $this->service->approve($this->admin('sarpras'), $this->booking('BK-DEMO-0004'));
    }

    public function test_bukan_admin_tidak_boleh_memutuskan(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->reject(User::factory()->role(Role::DOSEN, 'lab')->create(), $this->booking('BK-DEMO-0004'), 'Tidak boleh');
    }

    public function test_tidak_bisa_menyetujui_bila_bentrok_dengan_booking_disetujui(): void
    {
        $room = Room::query()->where('code', 'G1.4')->firstOrFail();
        Booking::query()->create([
            'code' => 'BK-UJI-0001', 'room_id' => $room->id, 'user_id' => 1, 'title' => 'Rapat lab', 'activity_type' => Booking::ACTIVITY_AKADEMIK,
            'starts_at' => '2026-12-02 11:00', 'ends_at' => '2026-12-02 12:00', 'participants' => 5, 'person_in_charge' => 'X', 'status' => Booking::STATUS_DISETUJUI,
        ]);

        try {
            $this->service->approve($this->admin('lab'), $this->booking('BK-DEMO-0004'));
            $this->fail('Seharusnya ditolak karena bentrok.');
        } catch (BookingRejected $e) {
            $this->assertSame('Tidak bisa disetujui. Bentrok dengan booking lain: 11.00–12.00. Tolak pengajuan ini dengan alasan.', $e->errors['conflict']);
        }

        $this->assertSame(Booking::STATUS_DIAJUKAN, $this->booking('BK-DEMO-0004')->status);
    }

    public function test_pengajuan_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi(): void
    {
        $admin = $this->admin('lab');
        $this->service->approve($admin, $this->booking('BK-DEMO-0004'));

        $this->expectException(BookingRejected::class);
        $this->service->reject($admin, $this->booking('BK-DEMO-0004'), 'Berubah pikiran');
    }

    public function test_pengajuan_yang_lewat_waktu_mulai_menjadi_kedaluwarsa(): void // AC-04.4
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 13:01'));

        $this->artisan('facility:expire-bookings')->expectsOutput('1 pengajuan kedaluwarsa.')->assertSuccessful();

        $expired = $this->booking('BK-DEMO-0003');
        $this->assertSame(Booking::STATUS_KEDALUWARSA, $expired->status);
        $this->assertNull($expired->decided_by);
        $this->assertNotNull($expired->decided_at);
        $this->assertSame(Booking::STATUS_DIAJUKAN, $this->booking('BK-DEMO-0004')->status, 'Pengajuan yang belum mulai tidak tersentuh');
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $expired->user_id, 'level' => 'Penting', 'title' => 'Booking kedaluwarsa: Seminar Karier BEM']);
    }

    public function test_kedaluwarsa_yang_dijalankan_dua_kali_tidak_menggandakan_data(): void // DEF-05, TC-DEF05-05
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 13:01'));

        $this->artisan('facility:expire-bookings')->expectsOutput('1 pengajuan kedaluwarsa.');
        $this->artisan('facility:expire-bookings')->expectsOutput('0 pengajuan kedaluwarsa.');

        $expired = $this->booking('BK-DEMO-0003');
        $this->assertSame(Booking::STATUS_KEDALUWARSA, $expired->status);
        $this->assertSame(1, DB::table('facility.audit_logs')->where('action', 'booking.expire')->where('object_id', (string) $expired->id)->count());
        $this->assertSame(1, DB::table('portal.notifications')->where('user_id', $expired->user_id)->where('title', 'Booking kedaluwarsa: Seminar Karier BEM')->count());
    }

    public function test_riwayat_keputusan_memuat_keputusan_admin_dan_sistem(): void
    {
        $admin = $this->admin('lab');
        $this->service->approve($admin, $this->booking('BK-DEMO-0004'));

        $this->assertEqualsCanonicalizing(['BK-DEMO-0004', 'BK-DEMO-0005'], $this->service->decisions($admin)->pluck('code')->all());
    }

    // ---------- pembantu ----------

    private function admin(string $unit): User
    {
        return User::factory()->role(Role::ADMIN_FASILITAS, $unit)->create();
    }

    private function booking(string $code): Booking
    {
        return Booking::query()->where('code', $code)->firstOrFail();
    }

    /** @return list<string> */
    private function codes($queue): array
    {
        return $queue->map(fn (array $row) => $row['booking']->code)->values()->all();
    }
}
