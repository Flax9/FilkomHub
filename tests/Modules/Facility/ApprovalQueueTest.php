<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\ApprovalQueue;
use App\Modules\Facility\Livewire\BookingForm;
use App\Modules\Facility\Livewire\RoomSearch;
use App\Modules\Facility\Models\Booking;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SCR-17 Antrean persetujuan dan jalur pengajuan bersaing (FAC-AC-04.1 s.d. 04.3, 14.3; KD-01 s.d. KD-03).
 */
class ApprovalQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
    }

    public function test_antrean_menampilkan_pengajuan_unit_dengan_penanda(): void
    {
        $this->actingAs($this->admin('lab'))->get('/facility/persetujuan')
            ->assertOk()
            ->assertSee('Antrean (2)')
            ->assertSee('Praktikum Pengganti Struktur Data')
            ->assertSee('Prioritas: akademik')
            ->assertSee('Bentrok dengan pengajuan lain')
            ->assertSee('Organisasi')
            ->assertSee('Budi Santoso')
            ->assertSee('Hanya ruang milik unit Anda yang tampil')
            ->assertDontSee('Seminar Karier BEM');
    }

    public function test_hanya_admin_fasilitas_yang_bisa_membuka_antrean(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get('/facility/persetujuan')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->get('/facility/persetujuan')->assertForbidden();
    }

    public function test_setujui_dari_antrean(): void
    {
        $booking = Booking::query()->where('code', 'BK-DEMO-0004')->firstOrFail();

        Livewire::actingAs($this->admin('lab'))->test(ApprovalQueue::class)
            ->call('approve', $booking->id)
            ->assertDispatched('toast', message: 'Booking BK-DEMO-0004 disetujui. Pemesan sudah diberi tahu. 1 pengajuan yang bentrok otomatis ditolak.')
            ->assertSee('Antrean (0)')
            ->call('setTab', 'riwayat')
            ->assertSee('Diputuskan oleh')
            ->assertSee('Alasan: Waktu ini sudah disetujui untuk kegiatan lain.');
    }

    public function test_setujui_yang_bentrok_dengan_booking_disetujui_menampilkan_galat(): void
    {
        $booking = Booking::query()->where('code', 'BK-DEMO-0004')->firstOrFail();
        Booking::query()->create([
            'code' => 'BK-UJI-0001', 'room_id' => $booking->room_id, 'user_id' => 1, 'title' => 'Rapat lab', 'activity_type' => Booking::ACTIVITY_AKADEMIK,
            'starts_at' => '2026-12-02 11:00', 'ends_at' => '2026-12-02 12:00', 'participants' => 5, 'person_in_charge' => 'X', 'status' => Booking::STATUS_DISETUJUI,
        ]);

        Livewire::actingAs($this->admin('lab'))->test(ApprovalQueue::class)
            ->call('approve', $booking->id)
            ->assertHasErrors("decision-{$booking->id}")
            ->assertSee('Keputusan belum bisa disimpan')
            ->assertSee('Tidak bisa disetujui. Bentrok dengan booking lain: 11.00–12.00.');
    }

    public function test_tolak_dari_antrean_wajib_beralasan(): void
    {
        $booking = Booking::query()->where('code', 'BK-DEMO-0003')->firstOrFail();

        Livewire::actingAs($this->admin('sarpras'))->test(ApprovalQueue::class)
            ->call('startReject', $booking->id)
            ->assertSee('Alasan penolakan')
            ->call('reject')
            ->assertHasErrors('reason')
            ->set('reason', 'Ruang dipakai rapat pimpinan.')
            ->call('reject')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Booking BK-DEMO-0003 ditolak. Alasan dikirim ke pemesan.');

        $this->assertSame(Booking::STATUS_DITOLAK, $booking->fresh()->status);
    }

    public function test_pemesan_melihat_alasan_penolakan_di_booking_saya(): void // SCR-16
    {
        $booking = Booking::query()->where('code', 'BK-DEMO-0003')->firstOrFail();
        Livewire::actingAs($this->admin('sarpras'))->test(ApprovalQueue::class)
            ->call('startReject', $booking->id)->set('reason', 'Ruang dipakai rapat pimpinan.')->call('reject');

        $this->actingAs(User::query()->findOrFail($booking->user_id))
            ->get('/facility/booking?tab=riwayat')
            ->assertSee('Alasan penolakan:')
            ->assertSee('Ruang dipakai rapat pimpinan.');
    }

    public function test_admin_tidak_bisa_menyentuh_pengajuan_unit_lain(): void
    {
        $booking = Booking::query()->where('code', 'BK-DEMO-0004')->firstOrFail();

        Livewire::actingAs($this->admin('sarpras'))->test(ApprovalQueue::class)
            ->call('startReject', $booking->id)
            ->assertForbidden();
    }

    public function test_pemesan_bisa_mengajukan_di_jam_yang_hanya_berisi_pengajuan_menunggu(): void // AC-14.3, KD-01
    {
        $dosen = $this->userWithRole(Role::DOSEN);
        $params = ['date' => '2026-11-30', 'start' => '13:00', 'end' => '15:00'];

        // A2.5 perlu persetujuan dan hanya terisi pengajuan Arif yang menunggu.
        Livewire::withQueryParams($params)->actingAs($dosen)->test(RoomSearch::class)
            ->assertSee('Anda tetap bisa mengajukan; admin unit yang memutuskan.');

        Livewire::withQueryParams($params + ['ruang' => 'A2.5'])->actingAs($dosen)->test(BookingForm::class)
            ->assertSee('Ada pengajuan lain untuk waktu ini')
            ->assertSee('Ajukan booking')
            ->set('title', 'Kuliah tamu')
            ->set('activityType', Booking::ACTIVITY_AKADEMIK)
            ->set('participants', '40')
            ->call('submit')
            ->assertHasNoErrors();

        $this->actingAs($this->admin('sarpras'))->get('/facility/persetujuan')
            ->assertSee('Antrean (2)')
            ->assertSee('Prioritas: akademik');
    }

    private function admin(string $unit): User
    {
        return User::factory()->role(Role::ADMIN_FASILITAS, $unit)->create();
    }
}
