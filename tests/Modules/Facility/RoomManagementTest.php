<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\MyBookings;
use App\Modules\Facility\Livewire\RoomManagement;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SCR-18 Kelola ruang (FAC-AC-05.1 s.d. 05.3) dan pencatatan akses ditolak (FAC-AC-11.3, FAC-NF-08).
 */
class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
    }

    public function test_halaman_menampilkan_ruang_unit_dan_aturannya(): void
    {
        $this->actingAs($this->admin('sarpras'))->get('/facility/kelola-ruang')
            ->assertOk()
            ->assertSee('Kelola ruang dan aturan')
            ->assertSee('Ruang milik unit Sarana Prasarana')
            ->assertSee('F2.3')
            ->assertSee('07.00–21.00')
            ->assertSee('Alasan nonaktif: Renovasi plafon')
            ->assertDontSee('Lab Pemrograman');
    }

    public function test_tambah_ruang_lewat_formulir(): void // AC-05.1
    {
        Livewire::actingAs($this->admin('lab'))->test(RoomManagement::class)
            ->call('startCreate')
            ->set('code', 'G2.1')
            ->set('name', 'Lab Jaringan')
            ->set('type', 'Laboratorium')
            ->set('building', 'Gedung G')
            ->set('capacity', '30')
            ->set('facilities', 'PC, Switch')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'G2.1 Lab Jaringan ditambahkan dan langsung tampil di pencarian ruang.')
            ->assertSee('G2.1');

        $this->assertDatabaseHas('facility.rooms', ['code' => 'G2.1', 'unit' => 'lab', 'floor' => 2]);
    }

    public function test_formulir_menolak_data_tidak_valid(): void
    {
        Livewire::actingAs($this->admin('lab'))->test(RoomManagement::class)
            ->call('startCreate')
            ->set('code', 'lab baru')
            ->set('capacity', '0')
            ->set('opensAt', '17:00')
            ->set('closesAt', '07:00')
            ->call('save')
            ->assertHasErrors(['code', 'name', 'building', 'capacity', 'closesAt'])
            ->assertSee('Gunakan format kode gedung, lantai, dan nomor ruang')
            ->assertSee('Jam tutup harus setelah jam buka.');

        Livewire::actingAs($this->admin('lab'))->test(RoomManagement::class)
            ->call('startCreate')
            ->set('code', 'F2.3')->set('name', 'Duplikat')->set('building', 'Gedung F')->set('capacity', '10')
            ->call('save')
            ->assertHasErrors('code')
            ->assertSee('Kode F2.3 sudah dipakai ruang lain.');
    }

    public function test_ubah_aturan_ruang(): void // AC-05.4
    {
        $room = Room::query()->where('code', 'F4.8')->firstOrFail();

        Livewire::actingAs($this->admin('sarpras'))->test(RoomManagement::class)
            ->call('startEdit', $room->id)
            ->assertSet('code', 'F4.8')
            ->assertSet('maxHours', '3')
            ->set('leadDays', '1')
            ->set('requiresApproval', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Perubahan F4.8 disimpan dan berlaku untuk booking baru.');

        $room->refresh()->load('rule');
        $this->assertTrue($room->requires_approval);
        $this->assertSame(1, $room->rule->lead_days);
    }

    public function test_nonaktifkan_menampilkan_booking_terdampak_lalu_membatalkannya(): void // AC-05.3
    {
        $room = Room::query()->where('code', 'F2.3')->firstOrFail();

        Livewire::actingAs($this->admin('sarpras'))->test(RoomManagement::class)
            ->call('startDeactivate', $room->id)
            ->assertSee('1 booking mendatang akan dibatalkan')
            ->assertSee('Belajar kelompok Basis Data')
            ->call('deactivate')
            ->assertHasErrors('reason')
            ->set('reason', 'Renovasi plafon')
            ->call('deactivate')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'F2.3 dinonaktifkan. 1 booking dibatalkan dan pemesannya sudah diberi tahu.');

        $owner = User::query()->findOrFail(Booking::query()->where('code', 'BK-DEMO-0002')->value('user_id'));
        Livewire::actingAs($owner)->test(MyBookings::class)->call('setTab', 'riwayat')->assertSee('Dibatalkan');
        $this->actingAs($owner)->get('/facility/ruang?date=2026-11-29&start=15:00&end=17:00')->assertSee('Ruang nonaktif: Renovasi plafon');
    }

    public function test_admin_tidak_bisa_mengelola_ruang_unit_lain_dan_tercatat(): void // AC-05.2, AC-11.3
    {
        $admin = $this->admin('lab');
        $room = Room::query()->where('code', 'F2.3')->firstOrFail();

        Livewire::actingAs($admin)->test(RoomManagement::class)
            ->call('startEdit', $room->id)
            ->assertForbidden();

        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'access.denied', 'object_type' => 'room', 'object_id' => (string) $room->id, 'actor_user_id' => $admin->id]);
    }

    public function test_akses_halaman_di_luar_peran_ditolak_dan_tercatat(): void // AC-11.3
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        $this->actingAs($user)->get('/facility/kelola-ruang')->assertForbidden();

        $this->assertDatabaseHas('facility.audit_logs', [
            'action' => 'access.denied', 'object_type' => 'route', 'object_id' => 'facility.manage.index', 'actor_user_id' => $user->id,
        ]);
    }

    public function test_akses_yang_diizinkan_tidak_dicatat_sebagai_ditolak(): void
    {
        $this->actingAs($this->admin('sarpras'))->get('/facility/kelola-ruang')->assertOk();

        $this->assertDatabaseMissing('facility.audit_logs', ['action' => 'access.denied']);
    }

    private function admin(string $unit): User
    {
        return User::factory()->role(Role::ADMIN_FASILITAS, $unit)->create();
    }
}
