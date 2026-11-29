<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\BookingForm;
use App\Modules\Facility\Livewire\MyBookings;
use App\Modules\Facility\Livewire\RoomSearch;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alur layar SCR-12 -> SCR-14 -> SCR-15 -> SCR-16 (FAC-AC-02.1 s.d. 02.5, FAC-F-20, FAC-NF-09: 3 layar).
 */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-11-30';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed(FacilitySeeder::class);
    }

    public function test_tombol_pilih_ruang_hanya_untuk_pemesan(): void
    {
        $params = ['date' => self::MONDAY, 'start' => '13:00', 'end' => '15:00'];

        Livewire::withQueryParams($params)->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)->assertSee('Pilih ruang ini')->assertSee('Booking saya');
        Livewire::withQueryParams($params)->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))
            ->test(RoomSearch::class)->assertDontSee('Pilih ruang ini');
    }

    public function test_tautan_formulir_dari_portal_membuka_ruang_terisi(): void // FAC-F-20
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))
            ->get('/facility/booking/baru?ruang=F2.3&date='.self::MONDAY.'&start=13:00&end=15:00')
            ->assertOk()
            ->assertSee('Isi data kegiatan')
            ->assertSee('Ruang Kelas')
            ->assertSee('Booking sekarang')
            ->assertSee('Jam operasional 07.00–21.00');
    }

    public function test_kode_ruang_huruf_kecil_di_tautan_tetap_dikenali(): void // DEF-03
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))
            ->get('/facility/booking/baru?ruang=f2.3')
            ->assertOk()
            ->assertSee('Isi data kegiatan')
            ->assertSee('Ruang Kelas');
    }

    public function test_formulir_tanpa_ruang_kembali_ke_pencarian(): void
    {
        Livewire::actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(BookingForm::class)
            ->assertRedirect(route('facility.rooms.index'));
    }

    public function test_peran_non_pemesan_tidak_bisa_membuka_formulir(): void
    {
        $this->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->get('/facility/booking/baru?ruang=F2.3')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::ADMIN_FASILITAS))->get('/facility/booking')->assertForbidden();
    }

    public function test_kolom_wajib_kosong_ditandai(): void // FAC-AC-02.2
    {
        $this->form('F2.3', '13:00', '15:00')
            ->set('title', '')
            ->call('submit')
            ->assertHasErrors(['title', 'activityType', 'participants'])
            ->assertSee('Wajib diisi.')
            ->assertSee('Pilih jenis kegiatan.');

        $this->assertDatabaseCount('facility.bookings', 5);
    }

    public function test_jam_bentrok_tampil_langsung_sebelum_dikirim(): void
    {
        $this->form('F2.3', '11:00', '12:00')
            ->assertSee('Jam ini tidak tersedia')
            ->assertSee('Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30).');
    }

    public function test_kirim_jam_bentrok_ditolak_dengan_banner(): void // FAC-AC-02.3
    {
        $this->filled($this->form('F2.3', '11:00', '12:00'))
            ->call('submit')
            ->assertHasErrors('conflict')
            ->assertSee('Waktu yang dipilih bentrok')
            ->assertSee('Lihat jam kosong');
    }

    public function test_booking_berhasil_dalam_tiga_layar(): void // FAC-AC-02.1, FAC-NF-09
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        $component = $this->filled($this->form('F2.3', '13:00', '15:00', $user))->call('submit')->assertHasNoErrors();

        $booking = Booking::query()->latest('id')->firstOrFail();
        $component->assertRedirect(route('facility.rooms.booked', ['booking' => $booking->code]));
        $this->assertSame(['Proyektor'], $booking->needs);

        $this->actingAs($user)->get(route('facility.rooms.booked', ['booking' => $booking->code]))
            ->assertOk()
            ->assertSee('Booking disetujui')
            ->assertSee($booking->code)
            ->assertSee('Sen, 30 Nov 2026, 13.00–15.00');
    }

    public function test_halaman_hasil_milik_orang_lain_ditolak(): void
    {
        $booking = $this->book($this->userWithRole(Role::MAHASISWA));

        $this->actingAs($this->userWithRole(Role::DOSEN))
            ->get(route('facility.rooms.booked', ['booking' => $booking->code]))
            ->assertForbidden();
    }

    public function test_booking_saya_menampilkan_booking_mendatang_dan_menyorot_dari_notifikasi(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->book($user);

        $this->actingAs($user)->get(route('facility.bookings.index', ['booking' => $booking->code]))
            ->assertOk()
            ->assertSee('Mendatang (1)')
            ->assertSee('Belajar kelompok')
            ->assertSee('Ubah waktu')
            ->assertSee('bg-brand-50', false);
    }

    public function test_ubah_waktu_dari_booking_saya(): void // FAC-AC-02.5
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->book($user);

        Livewire::actingAs($user)->test(MyBookings::class)
            ->call('startEdit', $booking->id)
            ->assertSet('editStart', '13:00')
            ->set('editStart', '11:00')
            ->set('editEnd', '12:00')
            ->call('saveEdit')
            ->assertHasErrors('conflict')
            ->assertSee('Waktu baru belum bisa dipakai')
            ->set('editStart', '15:00')
            ->set('editEnd', '17:00')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Waktu booking diperbarui.');

        $this->assertSame('15:00', $booking->fresh()->starts_at->format('H:i'));
    }

    public function test_batalkan_dari_booking_saya(): void // FAC-AC-02.5
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $booking = $this->book($user);

        Livewire::actingAs($user)->test(MyBookings::class)
            ->call('confirmCancel', $booking->id)
            ->assertSee('Batalkan booking ini?')
            ->call('cancel')
            ->assertDispatched('toast', message: 'Booking dibatalkan. Ruang langsung tersedia kembali.')
            ->assertSee('Mendatang (0)')
            ->assertSee('Riwayat (1)');

        $this->assertSame(Booking::STATUS_DIBATALKAN, $booking->fresh()->status);
    }

    public function test_tidak_bisa_menyentuh_booking_orang_lain_lewat_komponen(): void
    {
        $booking = $this->book($this->userWithRole(Role::MAHASISWA));

        Livewire::actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(MyBookings::class)
            ->call('confirmCancel', $booking->id)
            ->assertForbidden();
    }

    // ---------- pembantu ----------

    private function form(string $room, string $start, string $end, $user = null)
    {
        return Livewire::withQueryParams(['ruang' => $room, 'date' => self::MONDAY, 'start' => $start, 'end' => $end])
            ->actingAs($user ?? $this->userWithRole(Role::MAHASISWA))
            ->test(BookingForm::class);
    }

    private function filled($component)
    {
        return $component
            ->set('title', 'Belajar kelompok')
            ->set('activityType', Booking::ACTIVITY_AKADEMIK)
            ->set('participants', '12')
            ->set('needs', ['Proyektor']);
    }

    private function book($user): Booking
    {
        return app(BookingService::class)->submit(
            $user,
            Room::query()->where('code', 'F2.3')->firstOrFail(),
            new BookingRequest('Belajar kelompok', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings(self::MONDAY, '13:00', '15:00'), 12, 'Rani'),
        );
    }
}
