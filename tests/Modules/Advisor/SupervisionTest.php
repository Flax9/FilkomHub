<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Livewire\SupervisionDetail;
use App\Modules\Advisor\Models\StudyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Dosen PA (ADV-UC-06): ADV-AC-01.2, 05.1 s.d. 05.4.
 */
class SupervisionTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $lecturer;

    private User $otherLecturer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);        // dosen pertama = Dosen PA di seeder
        $this->otherLecturer = $this->userWithRole(Role::DOSEN);
        $this->student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class);
    }

    private function submitPlan(): StudyPlan
    {
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->set('selected', ['CIF61801', 'CIF61554'])
            ->call('submit');

        return StudyPlan::query()->where('student_id', $this->student->id)->firstOrFail();
    }

    public function test_dosen_pa_hanya_melihat_mahasiswa_bimbingannya(): void
    {
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()->assertSee($this->student->name);
        $this->actingAs($this->otherLecturer)->get('/advisor/bimbingan')->assertOk()->assertDontSee($this->student->name);
    }

    public function test_profil_mahasiswa_bimbingan_tampil_dan_akses_dicatat(): void
    {
        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->student->id}")
            ->assertOk()
            ->assertSee('Kemajuan studi')
            ->assertSee('125 dari 144');

        $this->assertDatabaseHas('advisor.audit_logs', [
            'actor_id' => $this->lecturer->id, 'action' => 'akses_data_akademik', 'object_id' => $this->student->id,
        ]);
    }

    public function test_dosen_bukan_pembimbing_ditolak_dan_dicatat(): void
    {
        $this->actingAs($this->otherLecturer)->get("/advisor/bimbingan/{$this->student->id}")->assertForbidden();

        $this->assertDatabaseHas('advisor.audit_logs', [
            'actor_id' => $this->otherLecturer->id, 'action' => 'akses_ditolak', 'object_id' => $this->student->id,
        ]);
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_dosen_pa(): void
    {
        $this->actingAs($this->student)->get("/advisor/bimbingan/{$this->student->id}")->assertForbidden();
    }

    public function test_dosen_pa_menyetujui_rencana_dan_mahasiswa_diberi_notifikasi(): void
    {
        $plan = $this->submitPlan();

        Livewire::actingAs($this->lecturer)->test(SupervisionDetail::class, ['student' => $this->student->id])
            ->set('note', 'Fokus skripsi, beban sudah pas.')
            ->call('approve')
            ->assertDispatched('toast');

        $plan->refresh();
        $this->assertSame(StudyPlan::STATUS_DISETUJUI, $plan->status);
        $this->assertSame($this->lecturer->id, $plan->reviewed_by);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $this->student->id, 'title' => 'Rencana studi disetujui Dosen PA',
        ]);
    }

    public function test_minta_revisi_wajib_dengan_catatan(): void
    {
        $plan = $this->submitPlan();

        $page = Livewire::actingAs($this->lecturer)->test(SupervisionDetail::class, ['student' => $this->student->id])
            ->call('requestRevision')
            ->assertSet('errorMessage', 'Catatan wajib diisi bila meminta revisi.');

        $page->set('note', 'Tambahkan satu mata kuliah pilihan keamanan.')->call('requestRevision');

        $this->assertSame(StudyPlan::STATUS_PERLU_REVISI, $plan->refresh()->status);

        // Mahasiswa bisa mengubah lagi dan melihat catatan.
        Livewire::actingAs($this->student)->test(StudyPlanPage::class)
            ->assertSee('Tambahkan satu mata kuliah pilihan keamanan.')
            ->set('selected', ['CIF61801', 'CIF61554', 'CIF61753'])
            ->assertSet('errorMessage', null);
    }
}
