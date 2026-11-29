<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tata letak dasbor DEF-ADV-015: strip angka ringkas, kartu "Ringkasan akademik" diganti baris kecil
 * di bawah judul, grid lg 2/3 + 1/3, dan urutan baca satu kolom (order-*) di bawah lg.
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

    public function test_dash_10_kartu_ringkasan_akademik_hilang(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertDontSee('Ringkasan akademik')
            ->assertSee('Sisa syarat kelulusan')
            ->assertSee('IP per semester')
            ->assertSee('Rekomendasi jalur')
            ->assertSee('Prediksi risiko studi')
            ->assertSee('Portofolio');
    }

    public function test_dash_11_kolom_desktop_dan_urutan_baca_mobile(): void
    {
        $html = $this->actingAs($this->rani)->get('/advisor')->assertOk()->getContent();

        // Desktop: kolom kiri (2/3) syarat -> IP -> rekomendasi; kolom kanan (1/3) risiko -> portofolio.
        $this->assertStringContainsString('lg:grid-cols-3', $html);
        $left = $this->between($html, 'contents lg:col-span-2', 'contents lg:flex lg:flex-col');
        $this->assertSame(['syarat', 'ip', 'rekomendasi'], $this->cards($left));
        $right = $this->between($html, 'contents lg:flex lg:flex-col lg:gap-4">', 'Kirim eskalasi uji');
        $this->assertSame(['risiko', 'portofolio'], $this->cards($right));

        // Mobile (< lg): urutan visual dari order-*: syarat, risiko, rekomendasi, IP, portofolio.
        preg_match_all('/order-(\d) lg:order-none[^"]*" data-card="(\w+)"/', $html, $m);
        $order = array_combine($m[2], array_map('intval', $m[1]));
        asort($order);
        $this->assertSame(['syarat', 'risiko', 'rekomendasi', 'ip', 'portofolio'], array_keys($order));
        // Banner early warning di atas grid.
        $this->assertLessThan(strpos($html, 'data-testid="dashboard-grid"'), strpos($html, 'Peringatan dini'));
    }

    public function test_dash_12_ip_per_semester_dengan_garis_ambang_dan_teks_nilai(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Garis merah = batas IP 2,00; batang merah di bawah batas.')
            ->assertSee('Smt 1')
            ->assertSee('left: 50%', false);
    }

    public function test_dash_13_kartu_rekomendasi_jalur_mode_aturan(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Jalur karier paling sesuai')
            ->assertSee('Sumber: aturan')
            ->assertSee('Model AI sedang dinonaktifkan; ditampilkan hasil berbasis aturan.');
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
