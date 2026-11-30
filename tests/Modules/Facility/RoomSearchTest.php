<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\RoomDetail;
use App\Modules\Facility\Livewire\RoomSearch;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\ClassSchedule;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SCR-12 dan SCR-13 terhadap database sungguhan (FAC-AC-01.1 s.d. 01.5, FAC-F-05, FAC-NF-07).
 */
class RoomSearchTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-11-30';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00')); // Sabtu, sebelum tanggal uji
        $this->seed(FacilitySeeder::class);
    }

    public function test_daftar_ruang_tampil_dengan_status_dan_penyebab(): void
    {
        // Senin 10.00–12.00: F2.3 ada kuliah Pemrograman Lanjut, C1.2 nonaktif.
        Livewire::withQueryParams(['date' => self::MONDAY, 'start' => '10:00', 'end' => '12:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('F4.8')
            ->assertSee('Jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)')
            ->assertSee('Ruang nonaktif: Renovasi plafon')
            ->assertSee('7 ruang sesuai filter');
    }

    public function test_ruang_kosong_yang_melanggar_aturan_tidak_ditawarkan(): void // DEF-08, AC-14.1, 14.2
    {
        // Hari ini Sabtu 28 Nov: A2.5 (batas H-1) dan G1.4 (H-2) tidak bisa dibooking untuk hari ini.
        Livewire::withQueryParams(['date' => '2026-11-28', 'start' => '13:00', 'end' => '15:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('Tidak bisa dibooking')
            ->assertSee("Ruang ini harus diajukan paling lambat H\u{2011}1, yaitu Jumat, 27 Nov 2026.")
            ->assertDontSee('Pilih tanggal lain atau ruang lain')
            ->assertDontSee('booking/baru?ruang=A2.5', false)
            ->assertDontSee('booking/baru?ruang=G1.4', false)
            ->assertSee('booking/baru?ruang=F2.3', false); // F2.3 boleh diajukan di hari yang sama
    }

    public function test_detail_ruang_tidak_menawarkan_booking_lewat_batas_pengajuan(): void // DEF-08, AC-14.2
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $g14 = Room::query()->where('code', 'G1.4')->firstOrFail();

        // Hari ini (Sabtu 28 Nov) melewati batas H-2 G1.4: peringatan, tanpa tombol atau sel jam ke formulir.
        Livewire::withQueryParams(['date' => '2026-11-28'])->actingAs($user)
            ->test(RoomDetail::class, ['room' => $g14])
            ->assertSee('Tidak bisa dibooking untuk tanggal ini')
            ->assertSee("Ruang ini harus diajukan paling lambat H\u{2011}2, yaitu Kamis, 26 Nov 2026.")
            ->assertDontSee('booking/baru?ruang=G1.4', false);

        // Senin 30 Nov memenuhi H-2: booking ditawarkan seperti biasa.
        Livewire::withQueryParams(['date' => self::MONDAY])->actingAs($user)
            ->test(RoomDetail::class, ['room' => $g14])
            ->assertDontSee('Tidak bisa dibooking untuk tanggal ini')
            ->assertSee('booking/baru?ruang=G1.4', false);
    }

    public function test_durasi_melebihi_batas_disebut_di_kartu(): void // DEF-08, AC-14.1
    {
        // F2.3 maksimum 4 jam; 5 jam kosong tetapi tidak bisa dibooking.
        Livewire::withQueryParams(['date' => self::MONDAY, 'start' => '13:00', 'end' => '18:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('Durasi 5 jam melebihi batas ruang ini (maksimum 4 jam).')
            ->assertDontSee('booking/baru?ruang=F2.3', false);
    }

    public function test_filter_menampilkan_hanya_ruang_yang_memenuhi_semua_syarat(): void
    {
        Livewire::withQueryParams(['date' => self::MONDAY, 'start' => '13:00', 'end' => '15:00'])
            ->actingAs($this->userWithRole(Role::DOSEN))
            ->test(RoomSearch::class)
            ->set('minCapacity', '40')
            ->set('facilities', ['Sound system'])
            ->assertSee('A2.5')
            ->assertSee('F1.1')
            ->assertDontSee('F2.3')
            ->assertSee('2 ruang sesuai filter');
    }

    public function test_filter_tanpa_hasil_menyarankan_melonggarkan_filter(): void
    {
        Livewire::withQueryParams(['date' => self::MONDAY, 'start' => '13:00', 'end' => '15:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->set('minCapacity', '999')
            ->assertSee('Tidak ada ruang yang sesuai')
            ->assertSee('Coba longgarkan filter')
            ->call('resetFilters')
            ->assertSee('7 ruang sesuai filter');
    }

    public function test_jam_selesai_sebelum_mulai_menampilkan_galat(): void
    {
        Livewire::withQueryParams(['date' => self::MONDAY, 'start' => '15:00', 'end' => '13:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('Waktu selesai harus setelah waktu mulai');
    }

    public function test_detail_ruang_menampilkan_informasi_dan_aturan(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))
            ->get('/facility/ruang/G1.4?date='.self::MONDAY)
            ->assertOk()
            ->assertSee('Lab Pemrograman')
            ->assertSee('Laboratorium')               // unit pengelola
            ->assertSee('Jam operasional 07.00–17.00')
            ->assertSee('Diajukan paling lambat H-2')
            ->assertSee('Perlu persetujuan admin unit');
    }

    public function test_grid_detail_menandai_jam_kuliah(): void
    {
        $room = Room::query()->where('code', 'G1.4')->firstOrFail();

        Livewire::withQueryParams(['date' => self::MONDAY])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomDetail::class, ['room' => $room])
            ->assertSee('Kuliah')
            ->assertSee('Praktikum Algoritma');
    }

    public function test_halaman_masuk_menampilkan_ruang_kosong_hari_ini(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 08:00')); // F2.3 kosong sampai kuliah 10.00

        $this->get('/login')
            ->assertOk()
            ->assertSee('Hari ini di FILKOM, Senin, 30 November 2026')
            ->assertSee('Kosong sekarang sampai 10.00')
            ->assertSee('dari 6 ruang yang bisa dibooking')
            ->assertSee('Belum ada kegiatan terjadwal');
    }

    public function test_sinkron_jadwal_kuliah_menyalin_dari_sistem_akademik(): void
    {
        ClassSchedule::query()->delete();

        $this->artisan('facility:sync-class-schedules')->assertSuccessful();

        $f23 = Room::query()->where('code', 'F2.3')->value('id');
        $this->assertDatabaseHas('facility.class_schedules', [
            'room_id' => $f23, 'weekday' => 1, 'course_name' => 'Pemrograman Lanjut',
        ]);
    }

    public function test_database_menolak_dua_booking_aktif_yang_beririsan(): void
    {
        $room = Room::query()->where('code', 'F4.8')->firstOrFail();
        $attributes = [
            'room_id' => $room->id, 'user_id' => 1, 'title' => 'Diskusi', 'activity_type' => Booking::ACTIVITY_AKADEMIK,
            'participants' => 5, 'person_in_charge' => 'Rani', 'status' => Booking::STATUS_DISETUJUI,
        ];

        Booking::query()->create($attributes + ['code' => 'BK-T-1', 'starts_at' => self::MONDAY.' 13:00', 'ends_at' => self::MONDAY.' 15:00']);

        $this->expectException(QueryException::class); // exclusion constraint bookings_no_overlap
        Booking::query()->create($attributes + ['code' => 'BK-T-2', 'starts_at' => self::MONDAY.' 14:00', 'ends_at' => self::MONDAY.' 16:00']);
    }

    public function test_booking_ditolak_tidak_menghalangi_booking_baru_di_database(): void
    {
        $room = Room::query()->where('code', 'F4.8')->firstOrFail();
        $attributes = [
            'room_id' => $room->id, 'user_id' => 1, 'title' => 'Diskusi', 'activity_type' => Booking::ACTIVITY_AKADEMIK,
            'participants' => 5, 'person_in_charge' => 'Rani',
            'starts_at' => self::MONDAY.' 13:00', 'ends_at' => self::MONDAY.' 15:00',
        ];

        Booking::query()->create($attributes + ['code' => 'BK-T-3', 'status' => Booking::STATUS_DITOLAK]);
        Booking::query()->create($attributes + ['code' => 'BK-T-4', 'status' => Booking::STATUS_DIAJUKAN]);

        $this->assertDatabaseCount('facility.bookings', 7); // 5 contoh seeder + 2
    }
}
