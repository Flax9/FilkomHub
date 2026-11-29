<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\AcademicSyncService;
use App\Modules\Advisor\Services\PortfolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AC yang belum punya tes khusus saat pemetaan cakupan Langkah 2: ADV-AC-01.3 (penolakan dicatat di
 * audit, DEF-ADV-027), ADV-AC-02.4 (status memenuhi syarat kelulusan), dan ADV-AC-08.4 (draf saat sistem\n * akademik tidak tersedia).
 */
class AcceptanceGapTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_01_3_mahasiswa_membuka_berkas_mahasiswa_lain_lewat_url_ditolak_dan_dicatat(): void
    {
        Storage::fake('local');
        $this->userWithRole(Role::DOSEN);
        $rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class);

        $profile = AcademicProfile::query()->where('student_id', $rani->id)->firstOrFail();
        $pdf = UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\n%%EOF\n");
        $doc = app(PortfolioService::class)->submit($profile, [
            'category' => 'sertifikat', 'title' => 'Sertifikat uji akses', 'cluster' => null, 'level' => null, 'points' => 5,
        ], $pdf);

        $this->actingAs($andi)->get("/advisor/portofolio/{$doc->id}/berkas")->assertForbidden();

        $this->assertDatabaseHas('advisor.audit_logs', [
            'actor_id' => $andi->id, 'action' => 'akses_ditolak', 'object_type' => 'portfolio_document', 'object_id' => $doc->id,
        ]);
        // Pemilik tidak menghasilkan catatan penolakan.
        $this->actingAs($rani)->get("/advisor/portofolio/{$doc->id}/berkas")->assertOk();
        $this->assertSame(1, AuditLog::query()->where('action', 'akses_ditolak')->count());
    }

    public function test_ac_08_4_sistem_akademik_mati_draf_tetap_tersimpan_dan_divalidasi_ulang(): void
    {
        $this->userWithRole(Role::DOSEN);
        $rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class);

        // Sistem akademik tidak tersedia: draf tetap tersimpan di ADV dan divalidasi dengan data sinkron terakhir.
        config(['advisor.akademik_available' => false]);
        Livewire::actingAs($rani)->test(StudyPlanPage::class)
            ->set('selected', ['CIF61801', 'CIF61554'])
            ->assertDispatched('draft-saved')
            ->assertSee('Draf tersimpan otomatis');
        $plan = StudyPlan::query()->where('student_id', $rani->id)->firstOrFail();
        $this->assertEqualsCanonicalizing(['CIF61801', 'CIF61554'], $plan->courseCodes());
        $this->assertSame(AcademicSyncService::RESULT_UNAVAILABLE, app(AcademicSyncService::class)->syncStudent($rani));

        // Data tersedia lagi: setelah sinkron, draf yang sama divalidasi ulang terhadap data terbaru.
        config(['advisor.akademik_available' => true]);
        $this->assertSame(AcademicSyncService::RESULT_SYNCED, app(AcademicSyncService::class)->syncStudent($rani));
        Livewire::actingAs($rani)->test(StudyPlanPage::class)
            ->assertSet('selected', fn ($s) => count(array_intersect($s, ['CIF61801', 'CIF61554'])) === 2)
            ->assertSee('Lolos validasi');
    }

    public function test_ac_02_4_semua_syarat_terpenuhi_dasbor_menampilkan_memenuhi_syarat_kelulusan(): void
    {
        // Data akademik dummy khusus tes: semua mata kuliah TIF-2020 lulus (158 SKS >= 144).
        $catalog = require config('advisor.curriculum_paths.TIF-2020');
        $history = array_map(fn (array $c) => [$c[0], max(1, min(8, $c[3])), 'B'], $catalog['courses']);
        $path = tempnam(sys_get_temp_dir(), 'akd').'.php';
        file_put_contents($path, '<?php return '.var_export([
            '215150200111050' => ['prodi' => 'Teknik Informatika', 'angkatan' => 2021, 'curriculum' => 'TIF-2020', 'current_semester' => 9, 'history' => $history],
        ], true).';');
        config(['advisor.dummy_akademik_path' => $path]);

        $this->userWithRole(Role::DOSEN);
        $student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '215150200111050']);
        $this->seed(AdvisorSeeder::class);

        // SKM belum cukup: belum memenuhi.
        $this->actingAs($student)->get('/advisor')->assertOk()->assertSee('Belum memenuhi')->assertDontSee('Memenuhi syarat kelulusan');

        // Portofolio terverifikasi 100 poin: semua syarat terpenuhi.
        $profile = AcademicProfile::query()->where('student_id', $student->id)->firstOrFail();
        PortfolioDocument::query()->create([
            'profile_id' => $profile->id, 'category' => 'organisasi', 'title' => 'Ketua himpunan', 'level' => 'lokal',
            'skm_points' => 100, 'status' => PortfolioDocument::STATUS_TERVERIFIKASI, 'verified_at' => now(),
        ]);
        app(AcademicSyncService::class)->syncStudent($student);

        $this->actingAs($student)->get('/advisor')->assertOk()->assertSee('Memenuhi syarat kelulusan')->assertDontSee('Belum memenuhi');
        @unlink($path);
    }
}
