<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\DamageReportPage;
use App\Modules\Facility\Livewire\MaintenanceQueue;
use App\Modules\Facility\Models\DamageReport;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\DamageReportService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Laporan kerusakan dan penanganannya (FAC-F-13; FAC-AC-08.1 s.d. 08.4; FAC-UC-13, UC-14).
 */
class DamageReportTest extends TestCase
{
    use RefreshDatabase;

    private DamageReportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed(FacilitySeeder::class);
        Storage::fake('public');
        Storage::fake('local');
        $this->service = app(DamageReportService::class);
    }

    public function test_laporan_tercatat_dengan_ruang_pelapor_waktu_dan_status_baru(): void // AC-08.1
    {
        $reporter = $this->userWithRole(Role::MAHASISWA);

        $report = $this->service->report($reporter, $this->room('F2.3'), 'Proyektor tidak menyala, kabel HDMI putus',
            $this->photo('rusak.png'));

        $this->assertSame(DamageReport::STATUS_BARU, $report->status);
        $this->assertSame($reporter->id, $report->reporter_user_id);
        Storage::disk('public')->assertExists($report->photo_path);
        $this->assertDatabaseHas('facility.damage_report_histories', ['damage_report_id' => $report->id, 'status' => 'Baru', 'actor_user_id' => $reporter->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'damage.create', 'object_id' => (string) $report->id]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $reporter->id, 'level' => 'Info', 'title' => 'Laporan kerusakan diterima']);
    }

    public function test_deskripsi_terlalu_singkat_ditolak(): void
    {
        $this->expectException(BookingRejected::class);
        $this->service->report($this->userWithRole(Role::DOSEN), $this->room('F2.3'), 'rusak');
    }

    public function test_alur_status_dan_notifikasi_ke_pelapor(): void // AC-08.3
    {
        $reporter = $this->userWithRole(Role::MAHASISWA);
        $officer = $this->userWithRole(Role::PETUGAS_PEMELIHARAAN);
        $report = $this->service->report($reporter, $this->room('F2.3'), 'Proyektor tidak menyala sama sekali');

        $this->service->updateStatus($officer, $report, DamageReport::STATUS_DIPROSES);
        $this->service->updateStatus($officer, $report->fresh(), DamageReport::STATUS_SELESAI);

        $this->assertSame(DamageReport::STATUS_SELESAI, $report->fresh()->status);
        $this->assertDatabaseHas('facility.damage_report_histories', ['damage_report_id' => $report->id, 'status' => 'Diproses', 'actor_user_id' => $officer->id]);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'damage.status', 'object_id' => (string) $report->id, 'actor_user_id' => $officer->id]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $reporter->id, 'title' => "Laporan kerusakan {$report->code()}: Diproses"]);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $reporter->id, 'title' => "Laporan kerusakan {$report->code()}: Selesai"]);
    }

    public function test_status_tidak_bisa_mundur(): void
    {
        $officer = $this->userWithRole(Role::PETUGAS_PEMELIHARAAN);
        $report = $this->service->report($this->userWithRole(Role::MAHASISWA), $this->room('F2.3'), 'AC bocor menetes ke lantai');
        $this->service->updateStatus($officer, $report, DamageReport::STATUS_SELESAI);

        $this->expectException(BookingRejected::class);
        $this->service->updateStatus($officer, $report->fresh(), DamageReport::STATUS_DIPROSES);
    }

    public function test_tutup_hanya_untuk_laporan_selesai_dan_pindah_ke_riwayat(): void // AC-08.4
    {
        $officer = $this->userWithRole(Role::PETUGAS_PEMELIHARAAN);
        $report = $this->service->report($this->userWithRole(Role::MAHASISWA), $this->room('F2.3'), 'Kursi patah di baris depan');

        try {
            $this->service->close($officer, $report);
            $this->fail('Laporan Baru seharusnya tidak bisa ditutup.');
        } catch (BookingRejected) {
        }

        $this->service->updateStatus($officer, $report, DamageReport::STATUS_SELESAI);
        $this->service->close($officer, $report->fresh());

        $this->assertNotContains($report->id, $this->service->forOfficer()->pluck('id')->all());
        $this->assertContains($report->id, $this->service->forOfficer(closed: true)->pluck('id')->all());
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'damage.close', 'object_id' => (string) $report->id]);
    }

    public function test_hanya_petugas_pemeliharaan_yang_mengubah_status(): void
    {
        $report = $this->service->report($this->userWithRole(Role::MAHASISWA), $this->room('F2.3'), 'Lampu kelas mati sebagian');

        $this->expectException(AuthorizationException::class);
        $this->service->updateStatus($this->userWithRole(Role::ADMIN_FASILITAS), $report, DamageReport::STATUS_DIPROSES);
    }

    public function test_daftar_aktif_terurut_dari_terbaru(): void // AC-08.2
    {
        $reporter = $this->userWithRole(Role::MAHASISWA);
        $first = $this->service->report($reporter, $this->room('F2.3'), 'Proyektor tidak menyala sama sekali');
        $this->travel(5)->minutes();
        $second = $this->service->report($reporter, $this->room('A2.5'), 'Mikrofon berdengung keras');

        $this->assertSame([$second->id, $first->id], $this->service->forOfficer()->pluck('id')->all());
    }

    // ---------- layar ----------

    public function test_kode_ruang_huruf_kecil_di_tautan_tetap_terpilih(): void // DEF-03
    {
        Livewire::withQueryParams(['ruang' => ' f2.3 '])->actingAs($this->userWithRole(Role::DOSEN))
            ->test(DamageReportPage::class)
            ->assertSet('roomCode', 'F2.3');
    }

    public function test_formulir_dari_tautan_ruang_dan_laporan_saya(): void // AC-08.1, F-20
    {
        $reporter = $this->userWithRole(Role::DOSEN);

        $this->actingAs($reporter)->get('/facility/kerusakan?ruang=F2.3')->assertOk()->assertSee('Lapor kerusakan fasilitas');

        Livewire::withQueryParams(['ruang' => 'F2.3'])->actingAs($reporter)->test(DamageReportPage::class)
            ->assertSet('roomCode', 'F2.3')
            ->set('description', 'Proyektor tidak menyala, kabel HDMI putus')
            ->set('photo', $this->photo('rusak.png'))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('toast')
            ->assertSee('Proyektor tidak menyala, kabel HDMI putus')
            ->assertSee('Baru');

        $this->assertSame(1, DamageReport::query()->whereNotNull('photo_path')->count());
    }

    public function test_formulir_menolak_isian_tidak_valid_dan_foto_terlalu_besar(): void
    {
        Livewire::actingAs($this->userWithRole(Role::MAHASISWA))->test(DamageReportPage::class)
            ->set('photo', $this->photo('besar.png', 6 * 1024 * 1024))
            ->assertHasErrors('photo')
            ->assertSee('Foto maksimal 5 MB')
            ->call('submit')
            ->assertHasErrors(['roomCode', 'description'])
            ->assertSee('Pilih ruang yang rusak.')
            ->assertSee('Jelaskan kerusakannya.');

        $this->assertDatabaseCount('facility.damage_reports', 0);
    }

    public function test_antrean_petugas_memproses_sampai_menutup(): void // AC-08.2 s.d. 08.4
    {
        $report = $this->service->report($this->userWithRole(Role::MAHASISWA), $this->room('F2.3'), 'Proyektor tidak menyala sama sekali');
        $officer = $this->userWithRole(Role::PETUGAS_PEMELIHARAAN);

        $this->actingAs($officer)->get('/facility')->assertRedirect('/facility/pemeliharaan');

        Livewire::actingAs($officer)->test(MaintenanceQueue::class)
            ->assertSee('Aktif (1)')
            ->assertSee('Proyektor tidak menyala sama sekali')
            ->call('setStatus', $report->id, 'Diproses')
            ->assertDispatched('toast', message: "Laporan {$report->code()} kini Diproses. Pelapor sudah diberi tahu.")
            ->call('setStatus', $report->id, 'Selesai')
            ->call('close', $report->id)
            ->assertSee('Aktif (0)')
            ->call('setTab', 'riwayat')
            ->assertSee('Ditutup');
    }

    public function test_antrean_hanya_untuk_petugas_pemeliharaan(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get('/facility/pemeliharaan')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::PIMPINAN))->get('/facility/kerusakan')->assertForbidden();
    }

    /**
     * Foto PNG asli 1x1 piksel, opsional diperbesar sampai $bytes. Tidak memakai GD
     * (ekstensi GD tidak terpasang di image container dan tidak dibutuhkan aplikasi).
     */
    private function photo(string $name, int $bytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGBgAAAABQABXvMqGgAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, str_pad($png, max($bytes, strlen($png)), "\0"));
    }

    private function room(string $code): Room
    {
        return Room::query()->where('code', $code)->firstOrFail();
    }
}
