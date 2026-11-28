<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\SecurityVerification;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Verifikasi booking sah oleh petugas keamanan (FAC-F-12; FAC-AC-07.1 s.d. 07.4).
 * Data seeder (hari ini = Sabtu 28 Nov 2026): E3.2 hari ini 09.00–11.00 "Sidang Skripsi: Rekomendasi
 * Mata Kuliah" oleh Budi Santoso (Disetujui); A2.5 Senin 13.00–15.30 oleh Arif (Diajukan).
 */
class SecurityVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
    }

    public function test_hanya_petugas_keamanan_yang_bisa_membuka_verifikasi(): void
    {
        $this->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->get('/facility')->assertRedirect('/facility/verifikasi');
        $this->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->get('/facility/verifikasi')->assertOk()->assertSee('Verifikasi booking');
        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get('/facility/verifikasi')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::ADMIN_FASILITAS))->get('/facility/verifikasi')->assertForbidden();
    }

    public function test_memilih_ruang_menampilkan_booking_sah_dengan_data_minimum(): void // AC-07.1, 07.3
    {
        Livewire::actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->test(SecurityVerification::class)
            ->assertSee('Pilih ruang')
            ->set('roomCode', 'E3.2')
            ->assertSee('Sidang Skripsi: Rekomendasi Mata Kuliah')
            ->assertSee('Budi Santoso')
            ->assertSee('09.00–11.00')
            ->assertSee('Sedang berlangsung')
            ->assertDontSee('BK-DEMO-0001')   // nomor booking tidak ditampilkan
            ->assertDontSee('6 peserta');     // jumlah peserta tidak ditampilkan
    }

    public function test_pengajuan_yang_belum_disetujui_bukan_booking_sah(): void
    {
        Livewire::withQueryParams(['ruang' => 'A2.5', 'date' => '2026-11-30'])
            ->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))
            ->test(SecurityVerification::class)
            ->assertDontSee('Seminar Karier BEM')
            ->assertSee('Tidak ada booking sah');
    }

    public function test_kode_ruang_huruf_kecil_di_tautan_dinormalkan(): void // DEF-03
    {
        Livewire::withQueryParams(['ruang' => 'a2.5', 'date' => '2026-11-30'])
            ->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))
            ->test(SecurityVerification::class)
            ->assertSet('roomCode', 'A2.5');
    }

    public function test_ruang_tanpa_booking_menyatakan_tidak_ada_booking_sah(): void // AC-07.2
    {
        Livewire::actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->test(SecurityVerification::class)
            ->set('roomCode', 'F4.8')
            ->assertSee('Tidak ada booking sah')
            ->assertSee('Tidak ada booking yang disetujui di F4.8');
    }

    public function test_setiap_pemeriksaan_tercatat(): void // AC-07.4
    {
        $officer = $this->userWithRole(Role::PETUGAS_KEAMANAN);

        Livewire::actingAs($officer)->test(SecurityVerification::class)
            ->set('roomCode', 'E3.2')
            ->set('date', '2026-11-29');

        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.verify_view', 'object_id' => 'E3.2', 'actor_user_id' => $officer->id, 'new_values->date' => '2026-11-28', 'new_values->approved_bookings' => 1]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'booking.verify_view', 'object_id' => 'E3.2', 'new_values->date' => '2026-11-29', 'new_values->approved_bookings' => 0]);
        $this->assertDatabaseCount('facility.audit_logs', 2);
    }

    public function test_membuka_halaman_tanpa_memilih_ruang_tidak_dicatat(): void
    {
        Livewire::actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->test(SecurityVerification::class);

        $this->assertDatabaseMissing('facility.audit_logs', ['action' => 'booking.verify_view']);
    }
}
