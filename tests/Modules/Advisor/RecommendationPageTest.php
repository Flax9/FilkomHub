<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\RecommendationPage;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman Rekomendasi (C-3 T10): tiga kartu, banner fallback tanpa detail teknis, dua jalur, Tambah ke
 * rencana, akses hanya mahasiswa sendiri, waktu tampil <= 5 dtk saat AI macet (ADV-NF-01).
 */
class RecommendationPageTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://ai-service.test';

    private User $lecturer;

    private User $rani;

    private User $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class);
    }

    private function fakeCareer(array $probabilities): void
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        $spec = app(FeatureSpec::class);
        $labels = array_column($spec->model('jalur')['kelas'], 'label', 'kode');
        $sorted = $probabilities;
        arsort($sorted);
        [$top, $second] = array_keys($sorted);
        Http::preventStrayRequests();
        Http::fake([self::URL.'/predict/jalur' => Http::response([
            'model_version' => 'career-b-v2', 'spec_sha256' => $spec->hash('jalur'),
            'kelas' => $top, 'label' => $labels[$top], 'probabilitas' => $probabilities,
            'faktor' => [['fitur' => 'nilai_rumpun_data_ai', 'label' => 'Nilai rumpun Data & AI', 'nilai' => 3.9375, 'kontribusi' => 1.8, 'z' => 2.1, 'rata_rata_latih' => 2.93]],
            'peringatan' => [],
            'jalur_kedua' => ['kelas' => $second, 'label' => $labels[$second], 'probabilitas' => $probabilities[$second],
                'selisih_probabilitas' => round($probabilities[$top] - $probabilities[$second], 4), 'faktor_pembeda' => []],
        ])]);
    }

    public function test_rec_11_halaman_mode_ai_tiga_kartu(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.68, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.07, 'uiux' => 0.06]);

        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSeeInOrder(['Jalur karier paling sesuai', 'Skill gap terhadap jalur Data/AI', 'Mata kuliah pilihan yang disarankan'])
            ->assertSee('Sumber: AI')
            ->assertSee('Keyakinan')
            ->assertSee('68%')
            ->assertSee('berdasarkan model pada data contoh · career-b-v2')
            ->assertSeeInOrder(['Peluang tiap jalur', 'Data/AI', 'Software Engineering', 'Sistem Informasi', 'UI/UX', 'Jaringan &amp; Keamanan'], false)
            ->assertSee('Nilai rumpun Data & AI 3,94 — di atas rata-rata data contoh (2,93)')
            ->assertSee('Gap terbesar: ')
            ->assertSee('Jaringan &amp; Keamanan</span>', false)
            ->assertSee('Lihat tabel angka')
            ->assertSee('<caption class="sr-only">', false)
            ->assertSee('Komputasi Awan')
            ->assertSee('Lolos validasi')
            ->assertSee('Tambah ke rencana')
            ->assertDontSee('data-testid="fallback-banner"', false)
            ->assertDontSee('data-testid="two-paths"', false);
    }

    public function test_rec_12_banner_fallback_tanpa_detail_teknis(): void
    {
        // AI dimatikan (bawaan tes).
        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('Rekomendasi AI sedang dinonaktifkan; ditampilkan hasil berbasis aturan.')
            ->assertSee('Sumber: aturan')
            ->assertSee('Data/AI');

        // AI menyala tetapi gagal tersambung.
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        Http::fake([self::URL.'/*' => fn () => throw new ConnectionException('cURL error 6: Could not resolve host: ai-service.test')]);
        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('Rekomendasi AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.')
            ->assertDontSee('cURL')
            ->assertDontSee('ai-service.test')
            ->assertDontSee('koneksi_gagal');
    }

    public function test_rec_13_dua_jalur_teratas_ditampilkan(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.42, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.31, 'uiux' => 0.08]);

        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('data-testid="two-paths"', false)
            ->assertSeeInOrder(['Data/AI', 'atau', 'Sistem Informasi'])
            ->assertSee('Data/AI 42%, Sistem Informasi 31%.');
    }

    public function test_rec_14_tambah_ke_rencana_dari_halaman(): void
    {
        Livewire::actingAs($this->rani)->test(RecommendationPage::class)
            ->call('add', 'CIF61554')
            ->assertSee('Komputasi Awan ditambahkan ke draf rencana studi.')
            ->assertSee('Sudah di rencana')
            ->assertDispatched('toast');
        $this->assertSame(['CIF61554'], StudyPlan::query()->with('items')->where('student_id', $this->rani->id)->first()->courseCodes());

        // Gagal: duplikat (pesan ramah) dan kode di luar daftar saran.
        Livewire::actingAs($this->rani)->test(RecommendationPage::class)
            ->call('add', 'CIF61801')
            ->assertSee('Mata kuliah ini tidak ada dalam daftar saran.');

        StudyPlan::query()->where('student_id', $this->rani->id)->update(['status' => StudyPlan::STATUS_DIAJUKAN]);
        Livewire::actingAs($this->rani)->test(RecommendationPage::class)
            ->assertSee('Rencana studi semester berikutnya berstatus Diajukan')
            ->call('add', 'CIF61653')
            ->assertSee('Rencana studi berstatus Diajukan sehingga tidak dapat diubah dari halaman ini.');
        $this->assertSame(['CIF61554'], StudyPlan::query()->with('items')->where('student_id', $this->rani->id)->first()->courseCodes());
    }

    public function test_rec_15_akses_hanya_mahasiswa_sendiri_dan_menu(): void
    {
        $this->actingAs($this->lecturer)->get('/advisor/rekomendasi')->assertForbidden();
        auth()->logout();
        $this->get('/advisor/rekomendasi')->assertRedirect();

        // Rani tidak melihat data Andi (faktor rumpun SI 2,76 milik Andi).
        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertDontSee('Nilai rumpun Sistem Informasi 2,76')
            ->assertSee('Nilai rumpun Data & AI 3,94');
        $this->actingAs($this->andi)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('Nilai rumpun Sistem Informasi 2,76');

        // Menu navigasi untuk mahasiswa; dasbor menautkan ke halaman ini.
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Rekomendasi')
            ->assertSee('Lihat rekomendasi')
            ->assertSee(route('advisor.recommendation'), false);
    }

    public function test_rec_16_waktu_tampil_di_bawah_5_detik_saat_ai_macet(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr);
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => 'http://'.stream_socket_get_name($server, false)]);

        $start = microtime(true);
        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('Rekomendasi AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.');
        $elapsed = microtime(true) - $start;
        fclose($server);

        $this->assertLessThan(5.0, $elapsed, "Halaman tampil {$elapsed} dtk (ADV-NF-01).");
    }
}
