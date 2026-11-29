<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\RecommendationService;
use App\Modules\Advisor\Services\StudyPlanService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Mesin rekomendasi (C-3 T9, ADV-F-05): jalur dari AIAdapter (fallback aturan), faktor LR dengan
 * arah terhadap rata-rata, skill gap terhadap target jalur, MK pilihan tervalidasi, Tambah ke rencana.
 * Bawaan: AI mati (rule_only); skenario AI memakai Http::fake.
 */
class RecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://ai-service.test';

    private User $rani;

    private User $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class);
    }

    private function profile(User $u): AcademicProfile
    {
        return AcademicProfile::query()->where('student_id', $u->id)->firstOrFail();
    }

    private function service(): RecommendationService
    {
        return app(RecommendationService::class);
    }

    /** Peluang yang dijawab ai-service tiruan; diganti per kasus (Http::fake kedua tidak menimpa stub pertama). */
    private array $probabilities = [];

    private bool $faked = false;

    /** ai-service tiruan untuk /predict/jalur dengan peluang yang diberikan dan faktor ber-z. */
    private function fakeCareer(array $probabilities): void
    {
        $this->probabilities = $probabilities;
        if ($this->faked) {
            return;
        }
        $this->faked = true;
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        $spec = app(FeatureSpec::class);
        $labels = array_column($spec->model('jalur')['kelas'], 'label', 'kode');
        Http::preventStrayRequests();
        Http::fake([self::URL.'/predict/jalur' => function () use ($spec, $labels) {
            $p = $this->probabilities;                              // urutan kunci = urutan kelas spec
            $sorted = $p;
            arsort($sorted);
            [$top, $second] = array_keys($sorted);

            return Http::response([
                'model_version' => 'career-b-v2',
                'spec_sha256' => $spec->hash('jalur'),
                'kelas' => $top,
                'label' => $labels[$top],
                'probabilitas' => $p,
                'faktor' => [
                    ['fitur' => 'nilai_rumpun_data_ai', 'label' => 'Nilai rumpun Data & AI', 'nilai' => 3.9375, 'kontribusi' => 1.8, 'z' => 2.1, 'rata_rata_latih' => 2.93],
                    ['fitur' => 'nilai_rumpun_jaringan_keamanan', 'label' => 'Nilai rumpun Jaringan & Keamanan', 'nilai' => 2.0625, 'kontribusi' => 0.6, 'z' => -1.3, 'rata_rata_latih' => 2.77],
                    ['fitur' => 'n_sertifikat_data_ai', 'label' => 'Sertifikat Data & AI', 'nilai' => 1, 'kontribusi' => 0.2, 'z' => 0.6, 'rata_rata_latih' => 0.54],
                ],
                'peringatan' => [],
                'jalur_kedua' => ['kelas' => $second, 'label' => $labels[$second], 'probabilitas' => $p[$second],
                    'selisih_probabilitas' => round($p[$top] - $p[$second], 4), 'faktor_pembeda' => []],
            ]);
        }]);
    }

    public function test_rec_01_mode_aturan_jalur_faktor_gap_dan_mata_kuliah(): void
    {
        $rec = $this->service()->forProfile($this->profile($this->rani));

        $this->assertSame('rule_only', $rec->career->source);
        $this->assertSame('data_ai', $rec->targetPath);              // rumpun nilai tertinggi
        $this->assertCount(1, $rec->paths);
        $this->assertNull($rec->paths[0]['persen']);
        $this->assertFalse($rec->showSecond);
        $this->assertSame(['Nilai rumpun Data & AI 3,94 — rumpun dengan nilai tertinggi Anda'], $rec->factors);

        // Skill gap: 5 rumpun kompetensi, target = config (mu generator B) untuk jalur Data/AI.
        $this->assertSame(['pemrograman', 'data_ai', 'jaringan_keamanan', 'sistem_informasi', 'uiux'], array_column($rec->gaps, 'rumpun'));
        $this->assertSame([3.0, 3.5, 2.6, 2.8, 2.6], array_column($rec->gaps, 'target'));
        $this->assertSame('jaringan_keamanan', $rec->largestGap['rumpun']);
        $this->assertEqualsWithDelta(0.54, $rec->largestGap['gap'], 0.001);   // 2,60 - 2,06

        // MK pilihan: maks. 5, belum lulus/tidak sedang diambil, 100% lolos validasi (ADV-AC-03.3).
        // Mode cadangan: alasan tanpa angka skill gap (DEF-ADV-023).
        $this->assertNotEmpty($rec->courses);
        $this->assertLessThanOrEqual(5, count($rec->courses));
        $catalog = Course::query()->get()->keyBy('code');
        foreach ($rec->courses as $c) {
            $this->assertSame(Course::TYPE_PILIHAN, $catalog[$c['code']]->type);
            $this->assertTrue($c['valid'], $c['code']);
            $this->assertSame([], $c['issues']);
            $this->assertStringStartsWith('Memperkuat rumpun ', $c['reason']);
            $this->assertStringEndsWith(' untuk jalur Data/AI', $c['reason']);
            $this->assertDoesNotMatchRegularExpression('/\d,\d\d/', $c['reason']);
        }
        $history = $this->profile($this->rani)->courseHistories()->pluck('grade', 'course_code');
        foreach ($rec->courses as $c) {
            $this->assertFalse($history->has($c['code']) && in_array($history[$c['code']], [null, 'A', 'B+', 'B', 'C+', 'C'], true), $c['code']);
        }
    }

    public function test_rec_02_mode_ai_semua_jalur_urut_dan_faktor_berarah(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.55, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.2, 'uiux' => 0.06]);

        $rec = $this->service()->forProfile($this->profile($this->rani));

        $this->assertSame('ai', $rec->career->source);
        $this->assertSame(['data_ai', 'sistem_informasi', 'software_engineering', 'uiux', 'jaringan_keamanan'], array_column($rec->paths, 'kode'));
        $this->assertSame([55, 20, 19, 6, 0], array_column($rec->paths, 'persen'));
        $this->assertEqualsWithDelta(0.55, $rec->confidence(), 1e-9);
        $this->assertSame([
            'Nilai rumpun Data & AI 3,94 — di atas rata-rata data contoh (2,93)',
            'Nilai rumpun Jaringan & Keamanan 2,06 — di bawah rata-rata data contoh (2,77)',
            'Sertifikat Data & AI 1 — di atas rata-rata data contoh (0,54)',   // fitur bulat tanpa desimal
        ], $rec->factors);
    }

    public function test_rec_03_aturan_dua_jalur_teratas(): void
    {
        $profile = $this->profile($this->rani);

        // Selisih < 0,10.
        $this->fakeCareer(['software_engineering' => 0.04, 'data_ai' => 0.5, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.46, 'uiux' => 0.0]);
        $rec = $this->service()->forProfile($profile);
        $this->assertTrue($rec->showSecond);
        $this->assertSame('sistem_informasi', $rec->secondPath()['kode']);

        // Peluang teratas < 0,50 walau selisih besar.
        $this->fakeCareer(['software_engineering' => 0.2, 'data_ai' => 0.48, 'jaringan_keamanan' => 0.1, 'sistem_informasi' => 0.12, 'uiux' => 0.1]);
        $this->assertTrue($this->service()->forProfile($profile)->showSecond);

        // Teratas >= 0,50 dan selisih >= 0,10: satu jalur.
        $this->fakeCareer(['software_engineering' => 0.2, 'data_ai' => 0.68, 'jaringan_keamanan' => 0.02, 'sistem_informasi' => 0.05, 'uiux' => 0.05]);
        $rec = $this->service()->forProfile($profile);
        $this->assertFalse($rec->showSecond);
        $this->assertNull($rec->secondPath());
    }

    public function test_rec_04_validasi_prasyarat_dan_batas_sks(): void
    {
        $profile = $this->profile($this->rani);

        // ADV-AC-03.3: hanya MK yang lolos StudyPlanValidator yang disarankan.
        // Prasyarat: hapus riwayat Jaringan Komputer (CIF61402), prasyarat CIF61554 dan CIF61654.
        $before = array_column($this->service()->forProfile($profile)->courses, 'code');
        $this->assertContains('CIF61554', $before);
        $profile->courseHistories()->where('course_code', 'CIF61402')->delete();
        $after = array_column($this->service()->forProfile($profile)->courses, 'code');
        $this->assertNotContains('CIF61554', $after);
        $this->assertNotContains('CIF61654', $after);
        $this->assertContains('CIF61653', $after);                   // prasyarat lain terpenuhi
        $validator = app(StudyPlanService::class)->validator($profile);
        $ip = app(StudyPlanService::class)->previousIp($profile);
        foreach ($after as $code) {
            $this->assertTrue($validator->validate([$code], $ip)->passes(), $code);
        }

        // Batas SKS: draf sudah 24 SKS (batas IP 3,50 = 24) -> tidak ada saran (semua melebihi batas).
        $plans = app(StudyPlanService::class);
        $plan = $plans->currentPlanFor($profile);
        $codes = Course::query()->where('type', Course::TYPE_WAJIB)->orderBy('code')->get()
            ->reduce(fn ($carry, Course $c) => array_sum(array_map(fn ($k) => Course::query()->where('code', $k)->value('credits'), $carry)) + $c->credits <= 24 ? [...$carry, $c->code] : $carry, []);
        $plans->saveDraft($plan, $codes);
        $this->assertSame(24, $plans->validate($profile, $plan->refresh()->load('items'))->totalCredits);

        $this->assertSame([], $this->service()->forProfile($profile)->courses);
    }

    /** DEF-ADV-017: rumpun dengan target tertinggi untuk jalur lebih dahulu; tidak hanya satu rumpun. */
    public function test_rec_09_urutan_mk_menurut_target_rumpun_jalur(): void
    {
        $this->fakeCareer(['software_engineering' => 0.19, 'data_ai' => 0.55, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.2, 'uiux' => 0.06]);

        $rec = $this->service()->forProfile($this->profile($this->rani));
        $targets = config('advisor.recommendation.targets.data_ai');
        $order = array_map(fn ($c) => $targets[$c['cluster']], $rec->courses);

        $this->assertSame(['CIF61755', 'CIF61555', 'CIF61656', 'CIF61554', 'CIF61653'], array_column($rec->courses, 'code'));
        $this->assertSame($order, array_values(collect($order)->sortDesc()->all()));   // target tidak naik
        $this->assertGreaterThan(1, count(array_unique(array_column($rec->courses, 'cluster'))));
        $this->assertSame('Rumpun Pemrograman & Rekayasa Perangkat Lunak penting untuk jalur Data/AI (target 3,00)', $rec->courses[0]['reason']);
        $this->assertSame('Menutup gap Jaringan & Keamanan (2,06 dari target 2,60)', $rec->courses[3]['reason']);
        $this->assertTrue(collect($rec->courses)->every(fn ($c) => $c['valid']));
    }

    public function test_rec_05_tambah_ke_rencana_berhasil_dan_ditandai(): void
    {
        $profile = $this->profile($this->rani);

        $plan = $this->service()->addToPlan($profile, 'CIF61554');

        $this->assertSame(StudyPlan::STATUS_DRAF, $plan->status);
        $this->assertContains('CIF61554', $plan->courseCodes());
        $this->assertSame($profile->current_semester + 1, $plan->target_semester);

        $byCode = array_column($this->service()->forProfile($profile)->courses, null, 'code');
        $this->assertTrue($byCode['CIF61554']['in_plan']);
        $this->assertSame('Draf', $this->service()->forProfile($profile)->planStatus);
    }

    public function test_rec_06_tambah_ke_rencana_gagal_dengan_pesan_ramah(): void
    {
        $profile = $this->profile($this->rani);
        $service = $this->service();

        $service->addToPlan($profile, 'CIF61554');
        try {
            $service->addToPlan($profile, 'CIF61554');
            $this->fail('Duplikat harus ditolak.');
        } catch (DomainException $e) {
            $this->assertSame('Komputasi Awan sudah ada di rencana studi.', $e->getMessage());
        }

        $profile->courseHistories()->where('course_code', 'CIF61402')->delete();
        try {
            $service->addToPlan($profile, 'CIF61654');
            $this->fail('Prasyarat belum lulus harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringStartsWith('Internet of Things belum dapat ditambahkan: Internet of Things membutuhkan prasyarat', $e->getMessage());
        }

        try {
            $service->addToPlan($profile, 'XXX999');
            $this->fail('MK di luar kurikulum harus ditolak.');
        } catch (DomainException $e) {
            $this->assertSame('Mata kuliah tidak ditemukan di kurikulum Anda.', $e->getMessage());
        }

        StudyPlan::query()->where('student_id', $this->rani->id)->update(['status' => StudyPlan::STATUS_DIAJUKAN]);
        try {
            $service->addToPlan($profile, 'CIF61653');
            $this->fail('Rencana Diajukan tidak dapat diubah.');
        } catch (DomainException $e) {
            $this->assertSame('Rencana studi berstatus Diajukan sehingga tidak dapat diubah dari halaman ini.', $e->getMessage());
        }
        $this->assertSame(['CIF61554'], StudyPlan::query()->with('items')->where('student_id', $this->rani->id)->first()->courseCodes());
        $this->assertFalse($service->forProfile($profile)->planEditable);
    }

    public function test_rec_07_target_skill_gap_sama_dengan_mu_generator_b(): void
    {
        $yaml = (string) file_get_contents(base_path('ai-service/config/generator_b.yaml'));
        preg_match('/^mu:\n((?:\s+- \[.*\n){5})/m', $yaml, $block);
        $this->assertNotEmpty($block, 'Blok mu tidak ditemukan di generator_b.yaml');
        preg_match_all('/- \[([^\]]+)\]/', $block[1], $rows);

        $spec = app(FeatureSpec::class);
        $paths = $spec->classCodes('jalur');
        $clusters = $spec->shared()['rumpun_kompetensi'];
        foreach ($rows[1] as $i => $row) {
            $mu = array_map(fn ($v) => min(4.0, max(0.0, (float) trim($v))), explode(',', $row));
            $this->assertSame(array_combine($clusters, $mu), config("advisor.recommendation.targets.{$paths[$i]}"), $paths[$i]);
        }
    }

    public function test_rec_08_data_mahasiswa_lain_tidak_tercampur(): void
    {
        $rani = $this->service()->forProfile($this->profile($this->rani));
        $andi = $this->service()->forProfile($this->profile($this->andi));

        $this->assertSame('data_ai', $rani->targetPath);
        $this->assertSame('sistem_informasi', $andi->targetPath);
        $this->assertNotEquals(array_column($rani->gaps, 'nilai'), array_column($andi->gaps, 'nilai'));
    }
}
