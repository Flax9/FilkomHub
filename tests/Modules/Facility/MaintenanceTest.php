<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\MaintenancePage;
use App\Modules\Facility\Livewire\RoomSearch;
use App\Modules\Facility\Models\AuditLog;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\MaintenanceRequest;
use App\Modules\Facility\Services\MaintenanceService;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Jadwal perawatan (FAC-F-14; FAC-AC-09.1 s.d. 09.4; KD-11).
 * Hari ini = Sabtu 28 Nov 2026 08.00. Data seeder: booking Rani F2.3 Minggu 29 Nov 15.00–17.00 (Disetujui);
 * perawatan F4.8 Sabtu 28 Nov 13.00–16.00 "Perbaikan AC".
 */
class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private MaintenanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
        $this->service = app(MaintenanceService::class);
    }

    public function test_jadwal_tersimpan_dan_ruang_tidak_tersedia_selama_perawatan(): void // AC-09.1, 09.2
    {
        $admin = $this->admin('sarpras');

        $result = $this->service->schedule($admin, $this->room('F4.8'), $this->request('2026-11-30 10:00', '2026-11-30 12:00', 'Ganti lampu'));

        $this->assertCount(1, $result['schedules']);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'maintenance.create', 'actor_user_id' => $admin->id]);
        Livewire::withQueryParams(['date' => '2026-11-30', 'start' => '10:00', 'end' => '12:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('Jadwal perawatan: Ganti lampu (10.00–12.00)');
    }

    public function test_booking_bentrok_ditampilkan_dan_menunggu_konfirmasi(): void // AC-09.3
    {
        $admin = $this->admin('sarpras');
        $request = $this->request('2026-11-29 14:00', '2026-11-29 18:00', 'Pengecatan dinding');

        $this->assertSame(['BK-DEMO-0002'], $this->service->affectedBookings($admin, $this->room('F2.3'), $request)->pluck('code')->all());

        try {
            $this->service->schedule($admin, $this->room('F2.3'), $request);
            $this->fail('Seharusnya meminta konfirmasi lebih dulu.');
        } catch (BookingRejected $e) {
            $this->assertArrayHasKey('affected', $e->errors);
        }

        $this->assertSame(Booking::STATUS_DISETUJUI, $this->booking('BK-DEMO-0002')->status);
        $this->assertDatabaseMissing('facility.maintenance_schedules', ['note' => 'Pengecatan dinding']);
    }

    public function test_setelah_konfirmasi_booking_dibatalkan_dan_pemesan_diberi_tahu(): void // AC-09.3, KD-11
    {
        $admin = $this->admin('sarpras');

        $result = $this->service->schedule($admin, $this->room('F2.3'), $this->request('2026-11-29 14:00', '2026-11-29 18:00', 'Pengecatan dinding'), cancelAffected: true);

        $booking = $this->booking('BK-DEMO-0002');
        $this->assertSame(['BK-DEMO-0002'], array_map(fn (Booking $b) => $b->code, $result['cancelled']));
        $this->assertSame(Booking::STATUS_DIBATALKAN, $booking->status);
        $this->assertDatabaseHas('facility.booking_status_histories', ['booking_id' => $booking->id, 'status' => 'Dibatalkan', 'reason' => 'Ruang dijadwalkan perawatan: Pengecatan dinding', 'actor_user_id' => $admin->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.cancel_maintenance', 'object_id' => (string) $booking->id]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $booking->user_id, 'level' => 'Penting', 'title' => 'Booking dibatalkan: ruang dijadwalkan perawatan (Belajar kelompok Basis Data)']);
    }

    public function test_perawatan_mingguan_dibuat_per_kejadian_dalam_satu_seri(): void
    {
        $result = $this->service->schedule($this->admin('lab'), $this->room('G1.4'),
            $this->request('2026-12-01 10:00', '2026-12-01 12:00', 'Pembersihan PC', weekly: true, until: '2026-12-22'));

        $starts = array_map(fn (MaintenanceSchedule $s) => $s->starts_at->toDateString(), $result['schedules']);
        $this->assertSame(['2026-12-01', '2026-12-08', '2026-12-15', '2026-12-22'], $starts);
        $this->assertCount(1, array_unique(array_map(fn (MaintenanceSchedule $s) => $s->series_id, $result['schedules'])));
    }

    public function test_pengulangan_dibatasi_26_kejadian(): void
    {
        $request = $this->request('2026-12-01 10:00', '2026-12-01 11:00', 'Cek rutin', weekly: true, until: '2027-12-31');

        $this->assertCount(MaintenanceRequest::MAX_OCCURRENCES, $request->occurrences());
    }

    public function test_perawatan_yang_tumpang_tindih_ditolak(): void
    {
        try {
            $this->service->schedule($this->admin('sarpras'), $this->room('F4.8'), $this->request('2026-11-28 14:00', '2026-11-28 15:00', 'Cek kabel'));
            $this->fail('Seharusnya ditolak karena tumpang tindih.');
        } catch (BookingRejected $e) {
            $this->assertStringContainsString('Sudah ada perawatan di F4.8', $e->errors['start']);
        }
    }

    public function test_isian_tidak_valid_ditolak(): void
    {
        $admin = $this->admin('sarpras');
        $room = $this->room('F4.8');

        foreach ([
            'end' => $this->request('2026-11-30 12:00', '2026-11-30 10:00', 'Ganti lampu'),
            'until' => $this->request('2026-11-30 10:00', '2026-11-30 12:00', 'Ganti lampu', weekly: true),
            'note' => $this->request('2026-11-30 10:00', '2026-11-30 12:00', ' '),
        ] as $field => $request) {
            try {
                $this->service->schedule($admin, $room, $request);
                $this->fail("Kolom {$field} seharusnya ditolak.");
            } catch (BookingRejected $e) {
                $this->assertArrayHasKey($field, $e->errors);
            }
        }
    }

    public function test_admin_unit_lain_tidak_boleh_menjadwalkan(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->schedule($this->admin('lab'), $this->room('F2.3'), $this->request('2026-11-30 10:00', '2026-11-30 12:00', 'Ganti lampu'));
    }

    public function test_batalkan_satu_kejadian_atau_seri_selanjutnya(): void // AC-09.4
    {
        $admin = $this->admin('lab');
        $schedules = $this->service->schedule($admin, $this->room('G1.4'),
            $this->request('2026-12-01 10:00', '2026-12-01 12:00', 'Pembersihan PC', weekly: true, until: '2026-12-22'))['schedules'];

        $this->assertSame(1, $this->service->cancel($admin, $schedules[0]->fresh('room')));
        $this->assertSame(2, $this->service->cancel($admin, $schedules[2]->fresh('room'), series: true));

        $this->assertSame(['2026-12-08'], MaintenanceSchedule::query()->where('series_id', $schedules[0]->series_id)->get()
            ->map(fn (MaintenanceSchedule $s) => $s->starts_at->toDateString())->all());
        $this->assertSame(3, AuditLog::query()->where('action', 'maintenance.cancel')->count());
    }

    public function test_akhiri_sekarang_membuat_ruang_tersedia_kembali(): void // AC-09.4
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-28 14:00'));
        $admin = $this->admin('sarpras');
        $ongoing = MaintenanceSchedule::query()->with('room')->where('note', 'Perbaikan AC')->firstOrFail();

        $this->service->finishNow($admin, $ongoing);

        $this->assertSame('2026-11-28 14:00:00', $ongoing->fresh()->ends_at->toDateTimeString());
        Livewire::withQueryParams(['date' => '2026-11-28', 'start' => '14:30', 'end' => '15:30'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertDontSee('Jadwal perawatan: Perbaikan AC');
    }

    public function test_akhiri_sekarang_hanya_untuk_yang_sedang_berlangsung(): void
    {
        $this->expectException(BookingRejected::class);
        $this->service->finishNow($this->admin('sarpras'), MaintenanceSchedule::query()->with('room')->where('note', 'Perbaikan AC')->firstOrFail());
    }

    // ---------- layar ----------

    public function test_layar_meminta_konfirmasi_lalu_membatalkan_booking_bentrok(): void // AC-09.3
    {
        Livewire::actingAs($this->admin('sarpras'))->test(MaintenancePage::class)
            ->call('openForm')
            ->set('roomCode', 'F2.3')
            ->set('startDate', '2026-11-29')->set('startTime', '14:00')
            ->set('endDate', '2026-11-29')->set('endTime', '18:00')
            ->set('note', 'Pengecatan dinding')
            ->call('save')
            ->assertSet('confirming', true)
            ->assertSee('1 booking bentrok dengan jadwal ini')
            ->assertSee('Belajar kelompok Basis Data')
            ->assertSee('Simpan dan batalkan 1 booking terdampak')
            ->call('save')
            ->assertDispatched('toast', message: 'Perawatan F2.3 dijadwalkan. 1 booking dibatalkan dan pemesannya sudah diberi tahu.')
            ->assertSee('Pengecatan dinding');

        $this->assertSame(Booking::STATUS_DIBATALKAN, $this->booking('BK-DEMO-0002')->status);
    }

    public function test_hanya_admin_yang_bisa_membuka_jadwal_perawatan(): void
    {
        $this->actingAs($this->admin('sarpras'))->get('/facility/perawatan')->assertOk()->assertSee('Jadwal perawatan')->assertSee('Perbaikan AC');
        $this->actingAs($this->userWithRole(Role::PETUGAS_PEMELIHARAAN))->get('/facility/perawatan')->assertForbidden();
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

    private function booking(string $code): Booking
    {
        return Booking::query()->where('code', $code)->firstOrFail();
    }

    private function request(string $start, string $end, string $note, bool $weekly = false, ?string $until = null): MaintenanceRequest
    {
        return new MaintenanceRequest(CarbonImmutable::parse($start), CarbonImmutable::parse($end), $note, $weekly,
            $until ? CarbonImmutable::parse($until) : null);
    }
}
