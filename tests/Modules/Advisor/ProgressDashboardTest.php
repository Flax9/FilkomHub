<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dasbor kemajuan studi (ADV-F-03): ADV-AC-02.1 s.d. 02.3 dan kepemilikan data (ADV-F-01).
 */
class ProgressDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class); // kurikulum, sinkron, portofolio contoh
    }

    public function test_ringkasan_memuat_ipk_sks_dan_syarat_belum_terpenuhi(): void
    {
        $summary = app(ProgressService::class)->forStudent($this->student->id);

        $this->assertSame(3.41, $summary->ipk);
        $this->assertSame(125, $summary->creditsPassed);
        $this->assertSame(19, $summary->creditsRemaining());
        $this->assertFalse($summary->meetsGraduationRequirements());
        $this->assertSame(['CIF61801'], array_column($summary->outstandingMandatory, 'code'));
        $this->assertTrue($summary->outstandingMandatory[0]['in_progress']);
    }

    public function test_dokumen_belum_diverifikasi_tidak_dihitung_skm(): void
    {
        $summary = app(ProgressService::class)->forStudent($this->student->id);

        $this->assertSame(60, $summary->skmVerified); // dokumen Menunggu (10 poin) tidak ikut
        $this->assertSame(1, $summary->pendingDocuments);
    }

    public function test_dasbor_menampilkan_sisa_syarat_kelulusan(): void
    {
        $this->actingAs($this->student)->get('/advisor')
            ->assertOk()
            ->assertSee('Sisa syarat kelulusan')
            ->assertSee('125 dari 144 SKS')
            ->assertSee('60 dari 100 poin')
            ->assertSee('Skripsi')
            ->assertSee('Menunggu verifikasi');
    }

    public function test_sistem_akademik_tidak_tersedia_menampilkan_data_terakhir(): void
    {
        config(['advisor.akademik_available' => false]);

        $this->actingAs($this->student)->get('/advisor')
            ->assertOk()
            ->assertSee('Sistem akademik sedang tidak tersedia')
            ->assertSee('125 dari 144 SKS');
    }

    public function test_mahasiswa_lain_tidak_melihat_data_mahasiswa_ini(): void
    {
        $other = User::factory()->role(Role::MAHASISWA)->create();

        $this->actingAs($other)->get('/advisor')
            ->assertOk()
            ->assertSee('Data akademik belum tersedia')
            ->assertDontSee('225150200111001');
    }
}
