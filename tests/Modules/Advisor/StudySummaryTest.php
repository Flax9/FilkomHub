<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Support\SimplePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ringkasan studi PDF (ADV-F-11, ADV-UC-12): ADV-AC-04.1 s.d. 04.4.
 */
class StudySummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private User $rani;

    private User $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN); // Dosen PA di seeder
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001', 'name' => 'Rani Putri Lestari']);
        $this->andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class);
    }

    private function pdf(User $as, User $of): string
    {
        $response = $this->actingAs($as)->get("/advisor/ringkasan-studi/{$of->id}")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename=ringkasan-studi-'.$of->nim_nip.'-tidak-resmi.pdf', $response->headers->get('Content-Disposition'));

        return $response->getContent();
    }

    public function test_ac_04_1_pdf_memuat_riwayat_mata_kuliah_ipk_dan_portofolio_terverifikasi(): void
    {
        $pdf = $this->pdf($this->rani, $this->rani);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        foreach (['Ringkasan Studi', 'Rani Putri Lestari', '225150200111001', 'IPK', '3,41', '125 dari 144 SKS',
            'Riwayat mata kuliah', 'Semester 1', 'CIF61101', 'Pancasila', 'CIF61801', 'berjalan',
            'Portofolio terverifikasi', 'Sertifikat TensorFlow Developer', 'Juara 2 Lomba Data Science Nasional'] as $text) {
            $this->assertStringContainsString($text, $pdf, $text);
        }
        // Dokumen berstatus Menunggu tidak dicantumkan.
        $this->assertStringNotContainsString('Pengurus Himpunan Mahasiswa Informatika', $pdf);
    }

    public function test_ac_04_2_setiap_halaman_berlabel_tidak_resmi_dan_bertautan_ke_transkrip_resmi_portal(): void
    {
        $pdf = $this->pdf($this->rani, $this->rani);

        $pages = preg_match_all('#/Type /Page /Parent#', $pdf);
        $this->assertGreaterThanOrEqual(2, $pages, 'Riwayat Rani cukup panjang untuk lebih dari satu halaman');
        $this->assertSame($pages, substr_count($pdf, '(DOKUMEN TIDAK RESMI)'));
        $this->assertSame($pages, substr_count($pdf, 'Dokumen tidak resmi. Untuk transkrip resmi, ajukan di helpdesk Portal FilkomHub:'));
        $url = route('portal.tickets.create', ['kategori' => 'transkrip', 'judul' => 'Pengajuan transkrip resmi']);
        $this->assertSame($pages, substr_count($pdf, '/S /URI /URI ('.$url.')'));
        $this->assertSame(1, substr_count($pdf, "Hal. 1/{$pages}"));
    }

    public function test_ac_04_3_mahasiswa_lain_dan_dosen_bukan_pembimbing_ditolak_dan_dicatat(): void
    {
        $this->actingAs($this->andi)->get("/advisor/ringkasan-studi/{$this->rani->id}")->assertForbidden();
        $other = $this->userWithRole(Role::DOSEN);
        $this->actingAs($other)->get("/advisor/ringkasan-studi/{$this->rani->id}")->assertForbidden();
        $this->actingAs($this->userWithRole(Role::STAF_ULT))->get("/advisor/ringkasan-studi/{$this->rani->id}")->assertForbidden();

        foreach ([$this->andi, $other] as $actor) {
            $this->assertDatabaseHas('advisor.audit_logs', [
                'actor_id' => $actor->id, 'action' => 'akses_ditolak', 'object_type' => 'ringkasan_studi', 'object_id' => $this->rani->id,
            ]);
        }
        $this->assertDatabaseMissing('advisor.audit_logs', ['action' => 'ringkasan_studi.diunduh']);

        // Dosen PA pembimbing boleh mengunduh untuk bahan bimbingan.
        $this->pdf($this->lecturer, $this->rani);
    }

    public function test_ac_04_4_unduhan_tercatat_di_audit(): void
    {
        $this->pdf($this->rani, $this->rani);
        $this->pdf($this->lecturer, $this->rani);

        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->rani->id, 'action' => 'ringkasan_studi.diunduh', 'object_id' => $this->rani->id]);
        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->lecturer->id, 'action' => 'ringkasan_studi.diunduh', 'object_id' => $this->rani->id]);
    }

    public function test_tombol_unduh_di_dasbor_dan_profil_bimbingan(): void
    {
        $url = route('advisor.summary.pdf', $this->rani->id);
        $this->actingAs($this->rani)->get('/advisor')->assertOk()->assertSee('Unduh ringkasan studi (PDF)')->assertSee($url);
        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->rani->id}")->assertOk()->assertSee($url);
    }

    public function test_penulis_pdf_meng_escape_teks_dan_memotong_kolom(): void
    {
        $pdf = new SimplePdf('Uji');
        $pdf->addPage();
        $pdf->text(10, 10, 'Kurung (a) \\ dan rumpun ≥ 2,00 – é');
        $out = $pdf->output();

        $this->assertStringContainsString('(Kurung \\(a\\) \\\\ dan rumpun >= 2,00', $out);
        $this->assertSame('Abcdefghi…', SimplePdf::fit('Abcdefghijklmnopqrstuvwxyz', 10 * 10 * 0.52, 10));
        $this->assertSame(['satu dua', 'tiga'], SimplePdf::wrap('satu dua tiga', 8 * 10 * 0.52, 10));
        $this->assertMatchesRegularExpression('/xref\n0 \d+\n0000000000 65535 f /', $out);
    }
}
