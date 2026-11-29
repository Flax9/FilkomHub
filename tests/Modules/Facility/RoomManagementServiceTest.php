<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\AuditLog;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\RoomData;
use App\Modules\Facility\Services\RoomManagementService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelola ruang dan aturan (FAC-F-09; FAC-AC-05.1 s.d. 05.4; keputusan KD-05).
 * Hari ini = Sabtu 28 Nov 2026. F2.3 (Sarpras) punya booking BK-DEMO-0002 Minggu 15.00–17.00 (Disetujui).
 */
class RoomManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    private RoomManagementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
        $this->service = app(RoomManagementService::class);
    }

    public function test_daftar_ruang_hanya_milik_unit_admin(): void
    {
        $this->assertSame(['G1.4'], $this->service->rooms($this->admin('lab'))->pluck('code')->all());
        $this->assertNotContains('G1.4', $this->service->rooms($this->admin('sarpras'))->pluck('code')->all());
    }

    public function test_tambah_ruang_langsung_tampil_di_pencarian(): void // AC-05.1
    {
        $admin = $this->admin('sarpras');

        $room = $this->service->create($admin, $this->data('f3.7', facilities: ['Proyektor', ' AC ', '']));

        $room = Room::query()->with(['rule', 'facilities'])->findOrFail($room->id);
        $this->assertSame('F3.7', $room->code);
        $this->assertSame(3, $room->floor);
        $this->assertSame('sarpras', $room->unit);
        $this->assertTrue($room->is_active);
        $this->assertSame(['AC', 'Proyektor'], $room->facilities->pluck('name')->all());
        $this->assertSame(180, $room->rule->max_duration_minutes);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'room.create', 'object_id' => 'F3.7', 'actor_user_id' => $admin->id]);

        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get('/facility/ruang')->assertSee('F3.7');
    }

    public function test_kode_ruang_harus_unik(): void
    {
        $this->expectException(BookingRejected::class);
        $this->service->create($this->admin('sarpras'), $this->data('F2.3'));
    }

    public function test_ubah_aturan_tercatat_dengan_nilai_lama_dan_baru(): void // AC-05.4
    {
        $admin = $this->admin('sarpras');
        $room = $this->room('F2.3');

        $this->service->update($admin, $room, $this->data('F2.3', leadDays: 3, capacity: 40));

        $log = AuditLog::query()->where('action', 'room.update')->sole();
        $this->assertSame($admin->id, $log->actor_user_id);
        $this->assertSame(0, $log->old_values['lead_days']);
        $this->assertSame(3, $log->new_values['lead_days']);
        $this->assertSame(48, $log->old_values['capacity']);
        $this->assertSame(40, $log->new_values['capacity']);
    }

    public function test_aturan_baru_berlaku_untuk_booking_baru_saja(): void // AC-05.4
    {
        $existing = Booking::query()->where('code', 'BK-DEMO-0002')->firstOrFail();
        $this->service->update($this->admin('sarpras'), $this->room('F2.3'), $this->data('F2.3', leadDays: 3));

        try {
            app(BookingService::class)->submit($this->userWithRole(Role::MAHASISWA), $this->room('F2.3'),
                new BookingRequest('Diskusi', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings('2026-11-30', '13:00', '15:00'), 5, 'Rani'));
            $this->fail('Booking H-2 seharusnya ditolak setelah aturan menjadi H-3.');
        } catch (BookingRejected $e) {
            $this->assertStringContainsString('paling lambat H-3', $e->errors['date']);
        }

        $this->assertSame(Booking::STATUS_DISETUJUI, $existing->fresh()->status, 'Booking lama tidak berubah');
    }

    public function test_admin_unit_lain_tidak_bisa_mengubah_ruang(): void // AC-05.2
    {
        $this->expectException(AuthorizationException::class);
        $this->service->update($this->admin('lab'), $this->room('F2.3'), $this->data('F2.3'));
    }

    public function test_bukan_admin_tidak_bisa_mengelola_ruang(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->rooms(User::factory()->role(Role::DOSEN, 'sarpras')->create());
    }

    public function test_nonaktifkan_membatalkan_booking_mendatang_dan_memberi_tahu(): void // AC-05.3, KD-05
    {
        $admin = $this->admin('sarpras');
        $room = $this->room('F2.3');
        $past = Booking::query()->create([
            'code' => 'BK-LAMA-0001', 'room_id' => $room->id, 'user_id' => 1, 'title' => 'Kegiatan lalu', 'activity_type' => Booking::ACTIVITY_AKADEMIK,
            'starts_at' => '2026-11-27 10:00', 'ends_at' => '2026-11-27 12:00', 'participants' => 5, 'person_in_charge' => 'X', 'status' => Booking::STATUS_DISETUJUI,
        ]);

        $this->assertSame(['BK-DEMO-0002'], $this->service->affectedBookings($room)->pluck('code')->all());

        $cancelled = $this->service->deactivate($admin, $room, 'Renovasi plafon sampai 30 Nov');

        $room->refresh();
        $booking = Booking::query()->where('code', 'BK-DEMO-0002')->firstOrFail();
        $this->assertFalse($room->is_active);
        $this->assertSame('Renovasi plafon sampai 30 Nov', $room->inactive_reason);
        $this->assertSame(['BK-DEMO-0002'], array_map(fn (Booking $b) => $b->code, $cancelled));
        $this->assertSame(Booking::STATUS_DIBATALKAN, $booking->status);
        $this->assertSame(Booking::STATUS_DISETUJUI, $past->fresh()->status, 'Booking yang sudah lewat tidak diubah');
        $this->assertDatabaseHas('facility.booking_status_histories', ['booking_id' => $booking->id, 'status' => 'Dibatalkan', 'reason' => 'Ruang dinonaktifkan: Renovasi plafon sampai 30 Nov', 'actor_user_id' => $admin->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'room.deactivate', 'object_id' => 'F2.3']);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.cancel_room_inactive', 'object_id' => (string) $booking->id]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $booking->user_id, 'level' => 'Penting', 'title' => 'Booking dibatalkan: ruang dinonaktifkan (Belajar kelompok Basis Data)']);
    }

    public function test_nonaktifkan_wajib_beralasan(): void
    {
        try {
            $this->service->deactivate($this->admin('sarpras'), $this->room('F2.3'), ' ');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (BookingRejected $e) {
            $this->assertArrayHasKey('reason', $e->errors);
        }

        $this->assertTrue($this->room('F2.3')->is_active);
    }

    public function test_aktifkan_kembali(): void
    {
        $admin = $this->admin('sarpras');
        $room = $this->room('C1.2'); // nonaktif di seeder

        $this->service->activate($admin, $room);

        $room->refresh();
        $this->assertTrue($room->is_active);
        $this->assertNull($room->inactive_reason);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'room.activate', 'object_id' => 'C1.2']);
    }

    // ---------- pembantu ----------

    private function admin(string $unit): User
    {
        return User::factory()->role(Role::ADMIN_FASILITAS, $unit)->create();
    }

    private function room(string $code): Room
    {
        return Room::query()->where('code', $code)->firstOrFail();
    }

    /** @param  list<string>  $facilities */
    private function data(string $code, int $leadDays = 0, int $capacity = 48, array $facilities = ['Proyektor']): RoomData
    {
        return new RoomData($code, 'Ruang Kelas', 'Kelas', 'Gedung F', $capacity, false, '07:00', '21:00', 180, $leadDays, $facilities);
    }
}
