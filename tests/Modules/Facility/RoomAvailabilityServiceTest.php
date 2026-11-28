<?php

namespace Tests\Modules\Facility;

use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\ClassSchedule;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomRule;
use App\Modules\Facility\Services\Availability;
use App\Modules\Facility\Services\RoomAvailabilityService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Unit test logika ketersediaan (FAC-AC-01.1, 01.4). Tanpa database: relasi diisi manual.
 */
class RoomAvailabilityServiceTest extends TestCase
{
    private const MONDAY = '2026-11-30';

    private RoomAvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RoomAvailabilityService;
    }

    public function test_ruang_tanpa_pemakaian_tersedia(): void
    {
        $result = $this->service->evaluate($this->room(), $this->slot('13:00', '15:00'));

        $this->assertTrue($result->isAvailable());
        $this->assertSame('ok', $result->tone());
    }

    public function test_ruang_nonaktif_tidak_tersedia_dengan_alasan(): void
    {
        $room = $this->room(['is_active' => false, 'inactive_reason' => 'Renovasi plafon']);

        $result = $this->service->evaluate($room, $this->slot('13:00', '15:00'));

        $this->assertSame(Availability::TIDAK_TERSEDIA, $result->status);
        $this->assertSame('nonaktif', $result->kind);
        $this->assertSame('Ruang nonaktif: Renovasi plafon', $result->reason);
    }

    public function test_di_luar_jam_operasional_tidak_tersedia(): void
    {
        $result = $this->service->evaluate($this->room(), $this->slot('20:00', '22:00'));

        $this->assertSame('jam', $result->kind);
        $this->assertSame('Di luar jam operasional (07.00–21.00)', $result->reason);
    }

    public function test_jadwal_perawatan_membuat_ruang_tidak_tersedia(): void
    {
        $room = $this->room(maintenance: [$this->maintenance('13:00', '16:00', 'Perbaikan AC')]);

        $result = $this->service->evaluate($room, $this->slot('14:00', '15:00'));

        $this->assertSame('perawatan', $result->kind);
        $this->assertSame('Jadwal perawatan: Perbaikan AC (13.00–16.00)', $result->reason);
    }

    public function test_jadwal_kuliah_memblokir_ruang_pada_hari_yang_sama(): void
    {
        $room = $this->room(classes: [$this->classSchedule(1, '10:00', '12:30')]);

        $blocked = $this->service->evaluate($room, $this->slot('11:00', '13:00'));
        $tuesday = $this->service->evaluate($room, TimeSlot::fromStrings('2026-12-01', '11:00', '13:00'));

        $this->assertSame('kuliah', $blocked->kind);
        $this->assertSame('Jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)', $blocked->reason);
        $this->assertTrue($tuesday->isAvailable(), 'Kuliah hari Senin tidak memblokir hari Selasa');
    }

    public function test_booking_aktif_membuat_ruang_terpakai(): void
    {
        $room = $this->room(bookings: [$this->booking(1, '13:00', '15:00', Booking::STATUS_DIAJUKAN)]);

        $result = $this->service->evaluate($room, $this->slot('14:00', '16:00'));

        $this->assertSame(Availability::TERPAKAI, $result->status);
        $this->assertSame('warn', $result->tone());
        $this->assertSame('Sudah dibooking 13.00–15.00 (menunggu persetujuan)', $result->reason);
    }

    public function test_booking_ditolak_atau_dibatalkan_tidak_menempati_ruang(): void
    {
        $room = $this->room(bookings: [
            $this->booking(1, '13:00', '15:00', Booking::STATUS_DITOLAK),
            $this->booking(2, '13:00', '15:00', Booking::STATUS_DIBATALKAN),
        ]);

        $this->assertTrue($this->service->evaluate($room, $this->slot('13:00', '15:00'))->isAvailable());
    }

    public function test_booking_yang_bersebelahan_tidak_dianggap_bentrok(): void
    {
        $room = $this->room(bookings: [$this->booking(1, '13:00', '15:00', Booking::STATUS_DISETUJUI)]);

        $this->assertTrue($this->service->evaluate($room, $this->slot('15:00', '17:00'))->isAvailable());
    }

    public function test_booking_sendiri_diabaikan_saat_mengubah_waktu(): void
    {
        $room = $this->room(bookings: [$this->booking(7, '13:00', '15:00', Booking::STATUS_DISETUJUI)]);

        $this->assertTrue($this->service->evaluate($room, $this->slot('14:00', '16:00'), ignoreBookingId: 7)->isAvailable());
    }

    public function test_segmen_garis_waktu_memuat_semua_pemakaian(): void
    {
        $room = $this->room(
            classes: [$this->classSchedule(1, '10:00', '12:30')],
            maintenance: [$this->maintenance('13:00', '16:00', 'Perbaikan AC')],
            bookings: [$this->booking(1, '17:00', '19:00', Booking::STATUS_DISETUJUI)],
        );

        $kinds = array_column($this->service->segments($room, CarbonImmutable::parse(self::MONDAY)), 'kind');

        $this->assertSame(['tutup', 'tutup', 'kuliah', 'rawat', 'booking'], $kinds);
    }

    public function test_grid_per_jam_mengikuti_jam_operasional(): void
    {
        $room = $this->room(classes: [$this->classSchedule(1, '10:00', '12:30')]);

        $grid = $this->service->hourlyGrid($room, CarbonImmutable::parse(self::MONDAY));

        $this->assertCount(14, $grid); // 07.00 s.d. 20.00
        $this->assertSame('kuliah', $grid[3]['availability']->kind); // 10.00–11.00
        $this->assertTrue($grid[0]['availability']->isAvailable());
    }

    public function test_kosong_sampai_kegiatan_berikutnya_atau_jam_tutup(): void
    {
        $room = $this->room(
            classes: [$this->classSchedule(1, '10:00', '12:30')],
            bookings: [$this->booking(1, '15:00', '17:00', Booking::STATUS_DISETUJUI)],
        );
        $monday = CarbonImmutable::parse(self::MONDAY);

        $this->assertSame(600, $this->service->freeUntil($room, $monday, 8 * 60));   // sampai kuliah 10.00
        $this->assertSame(900, $this->service->freeUntil($room, $monday, 13 * 60));  // sampai booking 15.00
        $this->assertSame(1260, $this->service->freeUntil($room, $monday, 18 * 60)); // sampai tutup 21.00
    }

    public function test_rentang_waktu_terbalik_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TimeSlot::fromStrings(self::MONDAY, '15:00', '13:00');
    }

    public function test_format_jam_indonesia(): void
    {
        $this->assertSame('13.00–15.30', TimeSlot::fromStrings(self::MONDAY, '13:00', '15:30')->label());
    }

    // ---------- pembuat data ----------

    private function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::fromStrings(self::MONDAY, $start, $end);
    }

    private function room(array $attributes = [], array $classes = [], array $maintenance = [], array $bookings = []): Room
    {
        $room = new Room(array_merge([
            'code' => 'F2.3', 'name' => 'Ruang Kelas', 'type' => 'Kelas', 'building' => 'Gedung F',
            'floor' => 2, 'capacity' => 48, 'unit' => 'sarpras', 'requires_approval' => false, 'is_active' => true,
        ], $attributes));
        $room->id = 1;

        $room->setRelation('rule', new RoomRule(['opens_at' => '07:00:00', 'closes_at' => '21:00:00', 'max_duration_minutes' => 240, 'lead_days' => 0]));
        $room->setRelation('classSchedules', collect($classes));
        $room->setRelation('maintenanceSchedules', collect($maintenance));
        $room->setRelation('bookings', collect($bookings));

        return $room;
    }

    private function classSchedule(int $weekday, string $start, string $end): ClassSchedule
    {
        return new ClassSchedule([
            'weekday' => $weekday, 'starts_at' => "{$start}:00", 'ends_at' => "{$end}:00",
            'course_code' => 'CIF61005', 'course_name' => 'Pemrograman Lanjut', 'class_name' => 'TI-B',
        ]);
    }

    private function maintenance(string $start, string $end, string $note): MaintenanceSchedule
    {
        return new MaintenanceSchedule([
            'starts_at' => self::MONDAY." {$start}", 'ends_at' => self::MONDAY." {$end}", 'note' => $note,
        ]);
    }

    private function booking(int $id, string $start, string $end, string $status): Booking
    {
        $booking = new Booking([
            'starts_at' => self::MONDAY." {$start}", 'ends_at' => self::MONDAY." {$end}", 'status' => $status,
        ]);
        $booking->id = $id;

        return $booking;
    }
}
