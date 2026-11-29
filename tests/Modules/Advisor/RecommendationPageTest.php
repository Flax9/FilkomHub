<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\RecommendationPage;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\RecommendationFeedback;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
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

    /** Livewire::withoutLazyLoading() memakai flag statis yang tidak di-reset antar tes; reset di sini. */
    protected function tearDown(): void
    {
        SupportLazyLoading::$disableWhileTesting = false;
        parent::tearDown();
    }

    /** Halaman lengkap (tanpa lazy loading); indikator proses diuji terpisah di test_rec_17. */
    private function page(User $user): TestResponse
    {
        Livewire::withoutLazyLoading();

        return $this->actingAs($user)->get('/advisor/rekomendasi');
    }

    public function test_rec_11_halaman_mode_ai_tiga_kartu(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.68, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.07, 'uiux' => 0.06]);

        $this->page($this->rani)->assertOk()
            ->assertSeeInOrder(['Jalur karier paling sesuai', 'Skill gap', 'Nilai rumpun Anda dibanding target jalur', 'Data/AI', 'Mata kuliah pilihan yang disarankan'])
            ->assertSee('Sumber: AI')
            ->assertSee('Keyakinan')
            ->assertSee('68%')
            ->assertSee('· career-b-v2')
            ->assertDontSee('berdasarkan model pada data contoh')
            ->assertSee('Hasil rekomendasi, bukan keputusan akademik. Diskusikan pilihan jalur dengan Dosen PA.')
            ->assertDontSee('AI sedang tidak tersedia')
            ->assertSee('data-testid="skill-gap"', false)                // DEF-ADV-023: tampil pada mode AI
            ->assertDontSee('data-testid="skill-gap-hidden"', false)
            ->assertSee('break-words', false)                            // DEF-ADV-018: label jalur membungkus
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
        $this->page($this->rani)->assertOk()
            ->assertSee('Rekomendasi AI sedang dinonaktifkan; ditampilkan hasil berbasis aturan.')
            ->assertSee('AI dinonaktifkan')                              // DEF-ADV-021
            ->assertDontSee('Sumber: aturan')
            ->assertSee('Data/AI')
            // DEF-ADV-023 (SCR-21b): skill gap disembunyikan disertai pesan; MK tanpa angka gap.
            ->assertSee('Analisis skill gap tersedia saat model AI aktif. Saat ini rekomendasi dihitung dengan aturan sederhana.')
            ->assertDontSee('dibanding target jalur')
            ->assertDontSee('Gap terbesar')
            ->assertDontSee('Menutup gap')
            ->assertSee('Memperkuat rumpun');

        // AI menyala tetapi gagal tersambung.
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        Http::fake([self::URL.'/*' => fn () => throw new ConnectionException('cURL error 6: Could not resolve host: ai-service.test')]);
        $this->page($this->rani)->assertOk()
            ->assertSee('Rekomendasi AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.')
            ->assertSee('AI sedang tidak tersedia')
            ->assertSee('data-testid="skill-gap-hidden"', false)
            ->assertDontSee('cURL')
            ->assertDontSee('ai-service.test')
            ->assertDontSee('koneksi_gagal');
    }

    public function test_rec_13_dua_jalur_teratas_ditampilkan(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.42, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.31, 'uiux' => 0.08]);

        $this->page($this->rani)->assertOk()
            ->assertSee('data-testid="two-paths"', false)
            ->assertSeeInOrder(['Data/AI', 'atau', 'Sistem Informasi'])
            ->assertSee('Data/AI 42%, Sistem Informasi 31%.');
    }

    public function test_rec_14_tambah_ke_rencana_dari_halaman(): void
    {
        Livewire::withoutLazyLoading()->actingAs($this->rani)->test(RecommendationPage::class)
            ->call('add', 'CIF61554')
            ->assertSee('Komputasi Awan ditambahkan ke draf rencana studi.')
            ->assertSee('Sudah di rencana')
            ->assertDispatched('toast');
        $this->assertSame(['CIF61554'], StudyPlan::query()->with('items')->where('student_id', $this->rani->id)->first()->courseCodes());

        // Gagal: duplikat (pesan ramah) dan kode di luar daftar saran.
        Livewire::withoutLazyLoading()->actingAs($this->rani)->test(RecommendationPage::class)
            ->call('add', 'CIF61801')
            ->assertSee('Mata kuliah ini tidak ada dalam daftar saran.');

        StudyPlan::query()->where('student_id', $this->rani->id)->update(['status' => StudyPlan::STATUS_DIAJUKAN]);
        Livewire::withoutLazyLoading()->actingAs($this->rani)->test(RecommendationPage::class)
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
        $this->page($this->rani)->assertOk()
            ->assertDontSee('Nilai rumpun Sistem Informasi 2,76')
            ->assertSee('Nilai rumpun Data & AI 3,94');
        $this->page($this->andi)->assertOk()
            ->assertSee('Nilai rumpun Sistem Informasi 2,76');

        // Menu navigasi sidebar untuk mahasiswa (kartu ringkas di dasbor dihapus, DEF-ADV-019).
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Rekomendasi')
            ->assertSee(route('advisor.recommendation'), false)
            ->assertDontSee('Lihat rekomendasi');
        $this->actingAs($this->lecturer)->get('/advisor')->assertOk()->assertDontSee(route('advisor.recommendation'), false);
    }

    public function test_rec_16_waktu_tampil_di_bawah_5_detik_saat_ai_macet(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr);
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => 'http://'.stream_socket_get_name($server, false)]);

        $start = microtime(true);
        $this->page($this->rani)->assertOk()
            ->assertSee('Rekomendasi AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.');
        $elapsed = microtime(true) - $start;
        fclose($server);

        $this->assertLessThan(4.5, $elapsed, "Hasil tampil {$elapsed} dtk (ADV-NF-01; timeout jalur 3 dtk).");
    }

    /** DEF-ADV-016: halaman langsung tampil dengan indikator proses; AI dipanggil saat komponen dimuat. */
    public function test_rec_17_indikator_proses_saat_menunggu_ai(): void
    {
        SupportLazyLoading::$disableWhileTesting = false;
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        Http::preventStrayRequests();
        Http::fake([self::URL.'/*' => Http::response([], 500)]);

        $this->actingAs($this->rani)->get('/advisor/rekomendasi')->assertOk()
            ->assertSee('data-testid="rec-loading"', false)
            ->assertSee('role="status"', false)
            ->assertSee('Memuat rekomendasi… Model AI sedang menghitung jalur karier Anda.')
            ->assertDontSee('Jalur karier paling sesuai');
        Http::assertNothingSent();                                      // AI belum dipanggil pada muatan awal
    }

    /** ADV-AC-03.5 (DEF-ADV-024): simpan lalu ubah penilaian; satu baris per rekomendasi; tercatat di audit. */
    public function test_rec_18_penilaian_disimpan_diubah_dan_diaudit(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.68, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.07, 'uiux' => 0.06]);

        $this->page($this->rani)->assertOk()
            ->assertSee('Apakah rekomendasi ini membantu?')
            ->assertSee('aria-pressed="false"', false)
            ->assertDontSee('Penilaian Anda:');

        $component = Livewire::withoutLazyLoading()->actingAs($this->rani)->test(RecommendationPage::class)
            ->call('rate', 'membantu')
            ->assertDispatched('toast')
            ->assertSee('Penilaian Anda: Membantu. Anda dapat mengubahnya.');

        $row = RecommendationFeedback::query()->sole();
        $this->assertSame($this->rani->id, $row->student_id);
        $this->assertSame(AcademicProfile::query()->where('student_id', $this->rani->id)->value('id'), $row->profile_id);
        $this->assertSame(9, $row->semester);
        $this->assertSame('data_ai', $row->path);
        $this->assertSame('ai', $row->source);
        $this->assertSame('career-b-v2', $row->model_version);
        $this->assertSame('membantu', $row->value);
        $this->assertNotNull($row->rated_at);

        $component->call('rate', 'tidak_membantu')
            ->assertSee('Penilaian Anda: Tidak membantu. Anda dapat mengubahnya.');
        $this->assertSame(1, RecommendationFeedback::query()->count());           // diubah, bukan ditambah
        $this->assertSame('tidak_membantu', RecommendationFeedback::query()->sole()->value);

        $audit = AuditLog::query()->where('action', 'rekomendasi.dinilai')->orderBy('id')->get();
        $this->assertCount(2, $audit);
        $this->assertSame($this->rani->id, $audit[0]->actor_id);
        $this->assertNull($audit[0]->old_values);
        $this->assertSame('membantu', $audit[0]->new_values['nilai']);
        $this->assertSame('membantu', $audit[1]->old_values['nilai']);
        $this->assertSame('tidak_membantu', $audit[1]->new_values['nilai']);

        // Mode cadangan: sumber rule_only tercatat, tanpa model_version.
        Http::fake([self::URL.'/*' => Http::response([], 503)]);
        config(['advisor.ai.enabled' => false]);
        Livewire::withoutLazyLoading()->actingAs($this->andi)->test(RecommendationPage::class)->call('rate', 'membantu');
        $andi = RecommendationFeedback::query()->where('student_id', $this->andi->id)->sole();
        $this->assertSame('rule_only', $andi->source);
        $this->assertNull($andi->model_version);
    }

    /** Mahasiswa lain tidak bisa menilai atas nama orang lain; nilai tidak dikenal ditolak; dosen tidak punya akses. */
    public function test_rec_19_penilaian_hanya_atas_nama_sendiri(): void
    {
        Livewire::withoutLazyLoading()->actingAs($this->rani)->test(RecommendationPage::class)->call('rate', 'membantu');

        // Andi menilai: hanya baris milik Andi yang dibuat/diubah; penilaian Rani tetap.
        Livewire::withoutLazyLoading()->actingAs($this->andi)->test(RecommendationPage::class)->call('rate', 'tidak_membantu');
        $this->assertSame('membantu', RecommendationFeedback::query()->where('student_id', $this->rani->id)->sole()->value);
        $this->assertSame('tidak_membantu', RecommendationFeedback::query()->where('student_id', $this->andi->id)->sole()->value);
        $andiFeedbackId = RecommendationFeedback::query()->where('student_id', $this->andi->id)->value('id');
        $this->assertSame([$andiFeedbackId], AuditLog::query()->where('action', 'rekomendasi.dinilai')->where('actor_id', $this->andi->id)->pluck('object_id')->all());

        // Tidak ada parameter mahasiswa: argumen tambahan diabaikan, profil tetap dari auth()->id().
        Livewire::withoutLazyLoading()->actingAs($this->andi)->test(RecommendationPage::class)->call('rate', 'membantu', $this->rani->id);
        $this->assertSame('membantu', RecommendationFeedback::query()->where('student_id', $this->rani->id)->sole()->value);
        $this->assertSame('membantu', RecommendationFeedback::query()->where('student_id', $this->andi->id)->sole()->value);
        $this->assertSame(2, RecommendationFeedback::query()->count());

        // Nilai tidak dikenal ditolak dengan pesan ramah, tanpa baris baru.
        Livewire::withoutLazyLoading()->actingAs($this->andi)->test(RecommendationPage::class)
            ->call('rate', 'sangat_membantu')
            ->assertSee('Pilihan penilaian tidak dikenal.');
        $this->assertSame(2, RecommendationFeedback::query()->count());

        // Dosen tidak dapat membuka halaman (dan karenanya tidak dapat menilai).
        $this->actingAs($this->lecturer)->get('/advisor/rekomendasi')->assertForbidden();
    }
}
