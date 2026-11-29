<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Models\StudyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alur rencana studi mahasiswa (ADV-UC-04): autosave, validasi, pemulihan draf, pengajuan.
 * Mahasiswa demo: IP semester terakhir 3,50 sehingga batas 24 SKS.
 */
class StudyPlanFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $lecturer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);
        $this->student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class);
    }

    private function plan(): StudyPlan
    {
        return StudyPlan::query()->with('items')->where('student_id', $this->student->id)->firstOrFail();
    }

    public function test_halaman_rencana_studi_hanya_untuk_mahasiswa(): void
    {
        $this->actingAs($this->student)->get('/advisor/rencana-studi')->assertOk()->assertSee('Rencana studi');
        $this->actingAs($this->lecturer)->get('/advisor/rencana-studi')->assertForbidden();
    }

    public function test_setiap_perubahan_pilihan_tersimpan_otomatis(): void
    {
        // ADV-AC-08.1
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->set('selected', ['CIF61801', 'CIF61554'])
            ->assertDispatched('draft-saved')
            ->assertSee('Draf tersimpan otomatis');

        $plan = $this->plan();
        $this->assertSame(StudyPlan::STATUS_DRAF, $plan->status);
        $this->assertNotNull($plan->draft_saved_at);
        $this->assertEqualsCanonicalizing(['CIF61801', 'CIF61554'], $plan->courseCodes());
        $this->assertSame(10, $plan->target_semester);
    }

    public function test_melebihi_batas_sks_ditandai_dan_tidak_bisa_diajukan(): void
    {
        $tooMany = ['CIF61801', 'CIF61554', 'CIF61555', 'CIF61653', 'CIF61654', 'CIF61656', 'CIF61753', 'CIF61754', 'CIF61755'];

        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->set('selected', $tooMany)
            ->assertSee('Total 30 SKS melebihi batas 24 SKS')
            ->call('submit')
            ->assertSet('errorMessage', 'Rencana studi masih melanggar aturan.');

        $this->assertSame(StudyPlan::STATUS_DRAF, $this->plan()->status);
    }

    public function test_rencana_valid_diajukan_dan_dosen_pa_diberi_notifikasi(): void
    {
        // ADV-AC-09.3
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->set('selected', ['CIF61801', 'CIF61554', 'CIF61753'])
            ->call('submit')
            ->assertDispatched('toast');

        $plan = $this->plan();
        $this->assertSame(StudyPlan::STATUS_DIAJUKAN, $plan->status);
        $this->assertNotNull($plan->submitted_at);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $this->lecturer->id,
            'source_module' => 'advisor',
            'title' => 'Rencana studi menunggu tinjauan',
        ]);
        $this->assertDatabaseHas('advisor.audit_logs', ['action' => 'rencana_studi.diajukan', 'object_id' => $plan->id]);
    }

    public function test_rencana_yang_sudah_diajukan_tidak_bisa_diubah(): void
    {
        $page = Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->set('selected', ['CIF61801'])
            ->call('submit');

        $page->set('selected', ['CIF61801', 'CIF61554'])
            ->assertSet('errorMessage', 'Rencana studi sudah diajukan dan tidak dapat diubah.')
            ->assertSet('selected', ['CIF61801']);
    }

    public function test_draf_dari_perangkat_dipulihkan_setelah_koneksi_kembali(): void
    {
        // ADV-AC-08.2: skrip halaman mengirim draf lokal yang belum tersimpan.
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->call('restoreDraft', ['CIF61801', 'CIF61755'])
            ->assertSet('recoveryMessage', 'Koneksi pulih. Draf rencana studi Anda dipulihkan tanpa kehilangan isian.');

        $this->assertEqualsCanonicalizing(['CIF61801', 'CIF61755'], $this->plan()->courseCodes());
    }

    public function test_draf_tersedia_dari_perangkat_lain(): void
    {
        // ADV-AC-08.3: draf disimpan di server, bukan hanya di perangkat.
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)->set('selected', ['CIF61801']);

        Livewire::actingAs($this->student)->test(StudyPlanPage::class)->assertSet('selected', ['CIF61801']);
    }
}
