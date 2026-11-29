<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\ConflictDetector;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * BookingService terhadap PostgreSQL (FAC-F-03, F-04, F-06, F-07, F-08; FAC-AC-02.x, 03.1, 14.x; FAC-NF-07, NF-08).
 *
 * Data seeder (hari ini = Sabtu 28 Nov 2026): kuliah F2.3 Senin 10.00–12.30; booking A2.5 Senin
 * 13.00–15.30 (Diajukan); booking F2.3 Minggu 15.00–17.00 (Disetujui); perawatan F4.8 Sabtu 13.00–16.00.
 */
class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-11-30';

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed(FacilitySeeder::class);
        $this->service = app(BookingService::class);
    }

    public function test_booking_ruang_tanpa_persetujuan_langsung_disetujui_dan_portal_diberi_tahu(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');

        $this->assertSame(Booking::STATUS_DISETUJUI, $booking->status);
        $this->assertMatchesRegularExpression('/^BK-2611-\d{4}$/', $booking->code);
        $this->assertDatabaseHas('facility.booking_status_histories', ['booking_id' => $booking->id, 'status' => 'Disetujui', 'actor_user_id' => $user->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.create', 'object_id' => (string) $booking->id, 'actor_user_id' => $user->id]);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $user->id, 'source_module' => 'facility', 'level' => 'Penting',
            'title' => 'Booking disetujui: Belajar kelompok',
        ]);
    }

    public function test_ruang_perlu_persetujuan_masuk_status_diajukan(): void
    {
        $user = $this->userWithRole(Role::DOSEN);

        $booking = $this->submit($user, 'G1.4', self::MONDAY, '10:00', '12:00'); // G1.4: H-2, perlu persetujuan

        $this->assertSame(Booking::STATUS_DIAJUKAN, $booking->status);
        $this->assertSame('Menunggu persetujuan', $booking->statusLabel());
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $user->id, 'level' => 'Info', 'title' => 'Booking diajukan: Belajar kelompok']);
    }

    public function test_booking_pengurus_organisasi_selalu_lewat_persetujuan(): void
    {
        $booking = $this->submit($this->userWithRole(Role::PENGURUS_ORGANISASI), 'F2.3', self::MONDAY, '15:30', '17:00');

        $this->assertSame(Booking::STATUS_DIAJUKAN, $booking->status);
    }

    public function test_bentrok_jadwal_kuliah_ditolak_dengan_penyebab(): void
    {
        $this->assertRejected('conflict', 'Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30).',
            fn () => $this->submit($this->userWithRole(Role::MAHASISWA), 'F2.3', self::MONDAY, '11:00', '12:00'));
    }

    public function test_bentrok_booking_lain_ditolak_dengan_penyebab(): void
    {
        // F2.3 langsung disetujui, jadi bentrok dengan booking apa pun ditolak.
        $this->assertRejected('conflict', 'Bentrok dengan booking lain: 15.00–17.00.',
            fn () => $this->submit($this->userWithRole(Role::MAHASISWA), 'F2.3', '2026-11-29', '16:00', '17:00'));
    }

    public function test_staf_ult_dan_staf_akademik_booking_seperti_dosen(): void // KD-12
    {
        $ult = $this->submit($this->userWithRole(Role::STAF_ULT), 'F2.3', self::MONDAY, '13:00', '15:00');
        $akademik = $this->submit($this->userWithRole(Role::STAF_AKADEMIK), 'F2.3', self::MONDAY, '15:00', '17:00');

        $this->assertSame(Booking::STATUS_DISETUJUI, $ult->status);
        $this->assertSame(Booking::STATUS_DISETUJUI, $akademik->status);
    }

    public function test_ruang_langsung_disetujui_menolak_bentrok_dengan_pengajuan_menunggu(): void
    {
        $this->submit($this->userWithRole(Role::PENGURUS_ORGANISASI), 'F2.3', self::MONDAY, '15:30', '17:00'); // Diajukan

        $this->assertRejected('conflict', 'Bentrok dengan booking lain: 15.30–17.00 (menunggu persetujuan).',
            fn () => $this->submit($this->userWithRole(Role::MAHASISWA), 'F2.3', self::MONDAY, '16:00', '17:00'));
    }

    public function test_ruang_perlu_persetujuan_boleh_bersaing_dengan_pengajuan_menunggu(): void // AC-14.3, KD-01
    {
        // A2.5 Senin 13.00–15.30 sudah ada pengajuan Arif (Diajukan).
        $booking = $this->submit($this->userWithRole(Role::DOSEN), 'A2.5', self::MONDAY, '14:00', '15:00');

        $this->assertSame(Booking::STATUS_DIAJUKAN, $booking->status);
    }

    public function test_pengajuan_tetap_ditolak_bila_bentrok_dengan_booking_disetujui(): void
    {
        $room = Room::query()->where('code', 'A2.5')->firstOrFail();
        Booking::query()->where('code', 'BK-DEMO-0003')->update(['status' => Booking::STATUS_DISETUJUI]);

        $this->assertRejected('conflict', 'Bentrok dengan booking lain: 13.00–15.30.',
            fn () => $this->service->submit($this->userWithRole(Role::DOSEN), $room, $this->request(self::MONDAY, '14:00', '15:00')));
    }

    public function test_bentrok_jadwal_perawatan_ditolak_dengan_penyebab(): void
    {
        $this->assertRejected('conflict', 'Bentrok dengan jadwal perawatan: Perbaikan AC (13.00–16.00).',
            fn () => $this->submit($this->userWithRole(Role::MAHASISWA), 'F4.8', '2026-11-28', '14:00', '15:00', participants: 5));
    }

    public function test_ruang_nonaktif_ditolak(): void
    {
        $this->assertRejected('conflict', 'Ruang nonaktif: Renovasi plafon. Pilih ruang lain.',
            fn () => $this->submit($this->userWithRole(Role::MAHASISWA), 'C1.2', self::MONDAY, '13:00', '15:00'));
    }

    public function test_pelanggaran_aturan_ruang_ditolak(): void
    {
        $user = $this->userWithRole(Role::DOSEN);

        $this->assertRejected('date', 'Ruang ini harus diajukan paling lambat H-2, yaitu Jumat, 27 Nov 2026. Pilih tanggal lain atau ruang lain.',
            fn () => $this->submit($user, 'G1.4', '2026-11-29', '10:00', '11:00'));
        $this->assertRejected('start', 'Di luar jam operasional ruang ini (07.00–17.00).',
            fn () => $this->submit($user, 'E3.2', self::MONDAY, '17:00', '18:00', participants: 5));
        $this->assertRejected('participants', 'Melebihi kapasitas ruang (10 orang). Kurangi peserta atau pilih ruang lain.',
            fn () => $this->submit($user, 'F4.8', self::MONDAY, '13:00', '15:00', participants: 20));

        $this->assertDatabaseCount('facility.bookings', 5); // hanya booking contoh seeder
    }

    public function test_exclusion_constraint_menolak_bila_pemeriksaan_aplikasi_terlewati(): void
    {
        // Simulasikan dua transaksi yang sama-sama lolos pemeriksaan: detektor bentrok dimatikan.
        $this->app->instance(ConflictDetector::class, new class extends ConflictDetector
        {
            public function __construct() {}

            public function find(Room $room, TimeSlot $slot, ?int $ignoreBookingId = null, bool $allowPending = false): ?string
            {
                return null;
            }
        });
        $service = app(BookingService::class);
        $room = Room::query()->where('code', 'F2.3')->firstOrFail(); // Minggu 15.00–17.00 sudah dibooking

        try {
            $service->submit($this->userWithRole(Role::MAHASISWA), $room, $this->request('2026-11-29', '16:00', '17:00'));
            $this->fail('Seharusnya ditolak database.');
        } catch (BookingRejected $e) {
            $this->assertSame('Waktu ini baru saja dibooking orang lain. Pilih jam lain atau ruang lain.', $e->errors['conflict']);
        }

        $this->assertDatabaseCount('facility.bookings', 5);
    }

    public function test_ubah_waktu_diperiksa_ulang_dan_tetap_disetujui(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');

        $updated = $this->service->reschedule($user, $booking, TimeSlot::fromStrings(self::MONDAY, '15:00', '17:00'));

        $this->assertSame(Booking::STATUS_DISETUJUI, $updated->status);
        $this->assertSame('2026-11-30 15:00:00', $updated->starts_at->toDateTimeString());
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.reschedule', 'object_id' => (string) $booking->id]);
    }

    public function test_ubah_ke_waktu_bentrok_ditolak_dan_booking_tidak_berubah(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');

        $this->assertRejected('conflict', 'Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30).',
            fn () => $this->service->reschedule($user, $booking, TimeSlot::fromStrings(self::MONDAY, '12:00', '14:00')));

        $this->assertSame('2026-11-30 13:00:00', $booking->fresh()->starts_at->toDateTimeString());
    }

    public function test_ubah_waktu_pada_ruang_perlu_persetujuan_diajukan_ulang(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');
        Room::query()->where('code', 'F2.3')->update(['requires_approval' => true]);

        $updated = $this->service->reschedule($user, $booking->fresh(), TimeSlot::fromStrings(self::MONDAY, '15:00', '17:00'));

        $this->assertSame(Booking::STATUS_DIAJUKAN, $updated->status);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $user->id, 'title' => 'Booking diajukan ulang: Belajar kelompok']);
    }

    public function test_batal_melepas_ruang_dan_memberi_tahu_pemesan(): void
    {
        $owner = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($owner, 'F2.3', self::MONDAY, '13:00', '15:00');

        $cancelled = $this->service->cancel($owner, $booking);
        $other = $this->submit($this->userWithRole(Role::DOSEN), 'F2.3', self::MONDAY, '13:00', '15:00');

        $this->assertSame(Booking::STATUS_DIBATALKAN, $cancelled->status);
        $this->assertSame(Booking::STATUS_DISETUJUI, $other->status, 'Slot yang dilepas langsung bisa dibooking lagi');
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $owner->id, 'level' => 'Info', 'title' => 'Booking dibatalkan: Belajar kelompok']);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.cancel', 'object_id' => (string) $booking->id]);
    }

    public function test_tidak_boleh_mengubah_booking_milik_orang_lain(): void
    {
        $booking = $this->submit($this->userWithRole(Role::MAHASISWA), 'F2.3', self::MONDAY, '13:00', '15:00');

        $this->expectException(AuthorizationException::class);
        $this->service->cancel($this->userWithRole(Role::MAHASISWA), $booking);
    }

    public function test_booking_yang_sudah_dimulai_tidak_bisa_dibatalkan(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 13:30'));

        $this->assertRejected('booking', 'Booking ini tidak bisa diubah lagi: sudah dimulai, selesai, atau tidak aktif.',
            fn () => $this->service->cancel($user, $booking->fresh()));
    }

    public function test_setiap_perubahan_status_punya_kunci_idempotensi_berbeda(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->submit($user, 'F2.3', self::MONDAY, '13:00', '15:00');
        $this->service->cancel($user, $booking);

        $keys = DB::table('portal.notifications')->where('user_id', $user->id)->orderBy('id')->pluck('idempotency_key')->all();

        $this->assertCount(2, array_unique($keys));
        $this->assertStringStartsWith("facility:booking-approved:{$booking->id}:", $keys[0]);
    }

    // ---------- pembantu ----------

    private function submit(User $user, string $code, string $date, string $start, string $end, int $participants = 12): Booking
    {
        $room = Room::query()->where('code', $code)->firstOrFail();

        return $this->service->submit($user, $room, $this->request($date, $start, $end, $participants));
    }

    private function request(string $date, string $start, string $end, int $participants = 12): BookingRequest
    {
        return new BookingRequest('Belajar kelompok', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings($date, $start, $end), $participants, 'Penanggung Jawab');
    }

    private function assertRejected(string $field, string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Seharusnya ditolak pada kolom {$field}.");
        } catch (BookingRejected $e) {
            $this->assertSame($message, $e->errors[$field] ?? null, 'Galat: '.json_encode($e->errors, JSON_UNESCAPED_UNICODE));
        }
    }
}
