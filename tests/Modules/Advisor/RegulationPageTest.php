<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\RegulationPage;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\RegulationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Parameter regulasi oleh Staf Akademik (ADV-UC-10): ADV-AC-07.1 s.d. 07.4.
 */
class RegulationPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdvisorSeeder::class);
    }

    public function test_staf_akademik_membuka_halaman_regulasi(): void
    {
        $this->actingAs($this->userWithRole(Role::STAF_AKADEMIK))->get('/advisor/regulasi')
            ->assertOk()->assertSee('Parameter regulasi')->assertSee('Berlaku');
    }

    public static function otherRoles(): array
    {
        return ['mahasiswa' => [Role::MAHASISWA], 'dosen' => [Role::DOSEN], 'staf_ult' => [Role::STAF_ULT]];
    }

    #[DataProvider('otherRoles')]
    public function test_peran_lain_ditolak(string $role): void
    {
        // ADV-AC-07.4
        $this->actingAs($this->userWithRole($role))->get('/advisor/regulasi')->assertForbidden();
    }

    public function test_aturan_bertanggal_mendatang_tidak_mengubah_aturan_yang_berlaku(): void
    {
        $staff = $this->userWithRole(Role::STAF_AKADEMIK);
        $future = now()->addMonth()->toDateString();

        Livewire::actingAs($staff)->test(RegulationPage::class)
            ->set('effectiveFrom', $future)
            ->set('creditLimits', [['min_ip' => 3.0, 'max_credits' => 22], ['min_ip' => 0, 'max_credits' => 15]])
            ->call('saveCreditLimits')
            ->assertHasNoErrors()
            ->assertSee('Terjadwal');

        $service = app(RegulationService::class);
        $this->assertSame(24, $service->value(RegulationParam::KEY_CREDIT_LIMITS)[0]['max_credits']);           // ADV-AC-07.2
        $this->assertSame(22, $service->value(RegulationParam::KEY_CREDIT_LIMITS, CarbonImmutable::parse($future))[0]['max_credits']); // ADV-AC-07.1
    }

    public function test_perubahan_dicatat_dengan_nilai_lama_dan_baru(): void
    {
        $staff = $this->userWithRole(Role::STAF_AKADEMIK);

        Livewire::actingAs($staff)->test(RegulationPage::class)
            ->set('creditsPerSemester', 20)
            ->call('saveCreditsPerSemester')
            ->assertHasNoErrors();

        // ADV-AC-07.3
        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $staff->id, 'action' => 'regulasi.diubah']);
        $log = AuditLog::query()->where('action', 'regulasi.diubah')->firstOrFail();
        $this->assertSame(18, $log->old_values['value']);
        $this->assertSame(20, $log->new_values['value']);
    }

    /**
     * Regresi DEF-ADV-001: proyek tanpa @tailwindcss/forms, jadi setiap kolom isian wajib
     * berkelas border eksplisit. Mencakup halaman regulasi dan catatan Dosen PA.
     */
    public function test_def_adv_001_semua_kolom_isian_memiliki_border(): void
    {
        $html = $this->actingAs($this->userWithRole(Role::STAF_AKADEMIK))->get('/advisor/regulasi')->assertOk()->getContent();
        $this->assertFieldsHaveBorder($html, 'halaman regulasi');

        // Catatan Dosen PA hanya tampil untuk rencana berstatus Diajukan.
        $lecturer = $this->userWithRole(Role::DOSEN);
        $student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class); // idempoten: sinkron profil + penugasan Dosen PA
        Livewire::actingAs($student)->test(StudyPlanPage::class)->set('selected', ['CIF61801'])->call('submit');

        $html = $this->actingAs($lecturer)->get("/advisor/bimbingan/{$student->id}")->assertOk()->getContent();
        $this->assertStringContainsString('id="note"', $html);
        $this->assertFieldsHaveBorder($html, 'catatan Dosen PA');
    }

    /** Regresi DEF-ADV-002: riwayat versi tampil sebagai kalimat, bukan JSON mentah. */
    public function test_def_adv_002_riwayat_versi_tidak_tampil_sebagai_json(): void
    {
        $html = $this->actingAs($this->userWithRole(Role::STAF_AKADEMIK))->get('/advisor/regulasi')
            ->assertOk()
            ->assertSee('IP ≥ 3,00: 24 SKS · IP ≥ 2,50: 21 SKS · IP ≥ 2,00: 18 SKS · IP ≥ 0,00: 15 SKS')
            ->assertSee('18 SKS per semester')
            ->assertSee('IP semester < 2,00 · tertinggal ≥ 12 SKS · sisa ≤ 2 semester')
            ->getContent();

        // Teks yang terlihat pengguna: tanpa tag, skrip, dan atribut (state Livewire ada di atribut).
        $visible = html_entity_decode(strip_tags(preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html)));
        foreach (['min_ip', 'max_credits', 'ip_semester_min', 'sks_tertinggal', '{"', '[{'] as $raw) {
            $this->assertStringNotContainsString($raw, $visible, "Teks halaman memuat JSON mentah: {$raw}");
        }
    }

    private function assertFieldsHaveBorder(string $html, string $context): void
    {
        preg_match_all('/<(input|textarea|select)\b[^>]*>/i', $html, $matches);
        $fields = array_filter($matches[0], fn (string $tag) => ! preg_match('/type="(hidden|checkbox|radio|file)"/', $tag));

        $this->assertNotEmpty($fields, "Tidak ada kolom isian di {$context}.");
        foreach ($fields as $tag) {
            $this->assertMatchesRegularExpression('/class="[^"]*\bborder border-line\b/', $tag, "Kolom tanpa border di {$context}: {$tag}");
        }
    }

    public function test_masukan_tidak_valid_ditolak(): void
    {
        Livewire::actingAs($this->userWithRole(Role::STAF_AKADEMIK))->test(RegulationPage::class)
            ->set('creditLimits', [['min_ip' => 5, 'max_credits' => 0]])
            ->call('saveCreditLimits')
            ->assertHasErrors(['creditLimits.0.min_ip', 'creditLimits.0.max_credits']);
    }
}
