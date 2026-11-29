<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\Ai\AIAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Tata letak dasbor DEF-ADV-015/019: strip angka ringkas, kartu "Ringkasan akademik" diganti baris kecil
 * di bawah judul, baris berpasangan (A: syarat | risiko; B: IP | portofolio) dengan items-stretch, urutan
 * DOM tanpa order CSS, dan dasbor tidak memanggil Model B (DEF-ADV-016).
 * Ukuran tinggi kolom (selisih <= 25 % pada 1280 px) diperiksa di peramban, bukan di sini.
 */
class DashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $rani;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class);
    }

    public function test_dash_09_strip_angka_ringkas_dan_baris_identitas(): void
    {
        $html = $this->actingAs($this->rani)->get('/advisor')->assertOk()->getContent();

        $this->assertStringContainsString('data-testid="stat-strip"', $html);
        $strip = $this->between($html, 'data-testid="stat-strip"', '</dl>');
        foreach (['IPK', '3,41', 'Semester', '9', 'SKS lulus', '125', '/144', 'Poin SKM', '60', '/100'] as $text) {
            $this->assertStringContainsString($text, $strip, $text);
        }
        // NIM, prodi, sinkron terakhir pindah ke baris kecil di bawah judul halaman.
        $this->assertMatchesRegularExpression('/NIM 225150200111001 · [^<]+ · Sinkron terakhir /', $html);
    }

    public function test_dash_10_kartu_ringkasan_akademik_dan_rekomendasi_jalur_hilang(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertDontSee('Ringkasan akademik')
            ->assertDontSee('Rekomendasi jalur')                       // DEF-ADV-019
            ->assertDontSee('Lihat rekomendasi')
            ->assertDontSee('data-card="rekomendasi"', false)
            ->assertSee('Sisa syarat kelulusan')
            ->assertSee('IP per semester')
            ->assertSee('Prediksi risiko studi')
            ->assertSee('Portofolio');
    }

    public function test_dash_11_baris_berpasangan_dan_urutan_dom(): void
    {
        $html = $this->actingAs($this->rani)->get('/advisor')->assertOk()->getContent();

        // DEF-ADV-019: baris A syarat | risiko, baris B IP | portofolio; tiap baris grid sendiri, items-stretch,
        // dua kolom minmax(0,1fr) + minmax(340px,400px) hanya mulai xl.
        $rowA = $this->between($html, 'data-testid="row-a"', 'data-testid="row-b"');
        $rowB = $this->between($html, 'data-testid="row-b"', 'Kirim eskalasi uji');
        $this->assertSame(['syarat', 'risiko'], $this->cards($rowA));
        $this->assertSame(['ip', 'portofolio'], $this->cards($rowB));
        $this->assertSame(2, substr_count($html, 'grid items-stretch gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(340px,400px)]'));
        $this->assertStringContainsString('[&amp;&gt;div:last-child]:flex-1', $html);  // kartu flex-col, badan mengisi
        $this->assertStringContainsString('mt-auto', $rowB);                           // aksi unggah di bawah

        // Urutan satu kolom = urutan DOM, tanpa order CSS: strip -> early warning -> syarat -> risiko -> IP -> portofolio.
        $this->assertDoesNotMatchRegularExpression('/\border-\d/', $html);
        preg_match_all('/data-card="(\w+)"/', $html, $m);
        $this->assertSame(['syarat', 'risiko', 'ip', 'portofolio'], $m[1]);
        $this->assertLessThan(strpos($html, 'id="ew-title"'), strpos($html, 'data-testid="stat-strip"'));
        $this->assertLessThan(strpos($html, 'data-testid="row-a"'), strpos($html, 'id="ew-title"'));
    }

    public function test_dash_12_ip_per_semester_dengan_garis_ambang_dan_teks_nilai(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Garis merah = batas IP 2,00; batang merah di bawah batas.')
            ->assertSee('Smt 1')
            ->assertSee('left: 50%', false);
    }

    /** DEF-ADV-019: membuka dasbor tidak memanggil Model B, baik lewat adapter maupun HTTP. */
    public function test_dash_13_dasbor_tidak_memanggil_predict_career(): void
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => 'http://ai-service.test']);
        Http::preventStrayRequests();
        Http::fake(['http://ai-service.test/*' => Http::response([], 500)]);

        $this->actingAs($this->rani)->get('/advisor')->assertOk();
        Http::assertNothingSent();

        $this->mock(AIAdapter::class, fn (MockInterface $m) => $m->shouldNotReceive('predictCareer'));
        $this->actingAs($this->rani)->get('/advisor')->assertOk()->assertSee('Prediksi risiko studi');
    }

    /** DEF-ADV-019: portofolio kosong memandu (kurang poin SKM + kategori), bukan hanya satu baris. */
    public function test_dash_16_portofolio_kosong_memandu(): void
    {
        PortfolioDocument::query()->delete();

        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('data-testid="portfolio-empty"', false)
            ->assertSee('Belum ada dokumen portofolio.')
            ->assertSee('Anda masih kurang 100 poin SKM. Unggah bukti kegiatan agar diverifikasi Staf ULT:')
            ->assertSeeInOrder(array_values(PortfolioDocument::CATEGORY_LABELS));
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);
        $this->assertNotFalse($start, $from);
        $end = strpos($html, $to, $start + strlen($from));
        $this->assertNotFalse($end, $to);

        return substr($html, $start, $end - $start);
    }

    /** @return list<string> */
    private function cards(string $html): array
    {
        preg_match_all('/data-card="(\w+)"/', $html, $m);

        return $m[1];
    }
}
