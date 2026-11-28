<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\Curriculum;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\Ai\CareerFeatureExtractor;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\Ai\RawStudent;
use App\Modules\Advisor\Services\Ai\RiskFeatureExtractor;
use App\Modules\Advisor\Services\Domain\Cluster;
use App\Modules\Advisor\Services\Domain\GradeScale;
use App\Modules\Advisor\Services\RegulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Paritas fitur Laravel <-> ai-service (C-3 T1). Acuan bersama:
 * ai-service/tests/fixtures/feature_parity.json, dihasilkan oleh python -m app.fixture_tool
 * dan diuji juga oleh ai-service/tests/test_features.py. Bila tes ini gagal, fitur aplikasi
 * berbeda dari fitur latih (training-serving skew).
 */
class FeatureParityTest extends TestCase
{
    use RefreshDatabase;

    private const TOLERANSI = 1e-9;

    private static function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__, 3).'/ai-service/tests/fixtures/feature_parity.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    private function spec(): FeatureSpec
    {
        return app(FeatureSpec::class);
    }

    private function extractor(string $model): CareerFeatureExtractor|RiskFeatureExtractor
    {
        return $model === 'jalur' ? app(CareerFeatureExtractor::class) : app(RiskFeatureExtractor::class);
    }

    /** @param array<string, int|float> $expected */
    private function assertVectorMatches(array $expected, array $actual, string $context): void
    {
        $this->assertSame(array_keys($expected), array_keys($actual), "Urutan fitur berbeda ({$context}).");
        foreach ($expected as $name => $value) {
            $this->assertEqualsWithDelta($value, $actual[$name], self::TOLERANSI, "{$context}: {$name}");
        }
    }

    public static function fixtureCases(): array
    {
        $cases = [];
        foreach (self::fixture()['mahasiswa'] as $student) {
            foreach (FeatureSpec::MODELS as $model) {
                $cases["{$student['id']} {$model}"] = [$student['id'], $model];
            }
        }

        return $cases;
    }

    #[DataProvider('fixtureCases')]
    public function test_paritas_fitur_dengan_python(string $id, string $model): void
    {
        $student = collect(self::fixture()['mahasiswa'])->firstWhere('id', $id);

        $vector = $this->extractor($model)->extract($student);

        $this->assertSame($model, $vector->model);
        $this->assertVectorMatches($student['expected'][$model], $vector->toArray(), "{$id}/{$model}");
    }

    /** Konteks aturan konsistensi label Model A (DEF-ADV-012) identik dengan Python. */
    #[DataProvider('contextCases')]
    public function test_paritas_konteks_risiko_dengan_python(string $id): void
    {
        $student = collect(self::fixture()['mahasiswa'])->firstWhere('id', $id);

        $this->assertSame($student['expected']['konteks_risiko'], app(RiskFeatureExtractor::class)->context($student));
    }

    public static function contextCases(): array
    {
        return collect(self::fixture()['mahasiswa'])->mapWithKeys(fn ($s) => [$s['id'] => [$s['id']]])->all();
    }

    public function test_hash_spec_per_model_sama_dengan_python(): void
    {
        $expected = self::fixture()['spec_sha256'];

        foreach (FeatureSpec::MODELS as $model) {
            $this->assertSame($expected[$model], $this->spec()->hash($model), $model);
        }
        $this->assertSame($this->spec()->hash('jalur'), app(CareerFeatureExtractor::class)->extract(['current_semester' => 1, 'history' => [], 'portfolio' => []])->specHash);
    }

    public function test_paritas_lewat_database_dan_hanya_dokumen_terverifikasi(): void
    {
        $this->seed(AdvisorSeeder::class);
        $student = collect(self::fixture()['mahasiswa'])->firstWhere('id', 'ulang_dan_portofolio');
        $catalog = $this->spec()->catalog();

        $user = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '235150200111099']);
        $profile = AcademicProfile::query()->create([
            'student_id' => $user->id, 'nim' => '235150200111099', 'prodi' => 'Teknik Informatika', 'angkatan' => 2023,
            'curriculum_id' => Curriculum::query()->where('code', 'TIF-2020')->value('id'),
            'current_semester' => $student['current_semester'],
        ]);
        foreach ($student['history'] as [$code, $semester, $grade]) {
            $profile->courseHistories()->create([
                'course_code' => $code, 'course_name' => $code, 'credits' => $catalog[$code]['sks'],
                'semester_taken' => $semester, 'grade' => $grade,
                'grade_point' => GradeScale::point($grade), 'passed' => GradeScale::isPassed($grade),
            ]);
        }
        foreach ($student['portfolio'] as $i => $doc) {
            PortfolioDocument::query()->create([
                'profile_id' => $profile->id, 'title' => "Dokumen {$i}", 'category' => $doc['kategori'],
                'cluster' => $doc['rumpun'], 'level' => $doc['tingkat'], 'skm_points' => $doc['poin_skm'], 'status' => $doc['status'],
            ]);
        }

        foreach (FeatureSpec::MODELS as $model) {
            $this->assertVectorMatches($student['expected'][$model], $this->extractor($model)->forProfile($profile)->toArray(), "DB/{$model}");
        }

        // Dokumen Menunggu tambahan tidak mengubah fitur.
        PortfolioDocument::query()->create(['profile_id' => $profile->id, 'title' => 'Baru', 'category' => 'sertifikat', 'cluster' => 'uiux', 'skm_points' => 40, 'status' => PortfolioDocument::STATUS_MENUNGGU]);
        $this->assertSame(0, app(CareerFeatureExtractor::class)->forProfile($profile)->values['n_sertifikat_uiux']);
        $this->assertSame(110, app(CareerFeatureExtractor::class)->forProfile($profile)->values['skm_total']);
    }

    public function test_katalog_spec_sama_dengan_kurikulum_aplikasi(): void
    {
        $this->seed(AdvisorSeeder::class);
        $source = require config('advisor.curriculum_paths.TIF-2020');
        $spec = $this->spec()->shared()['kurikulum'];

        $this->assertSame($source['curriculum']['code'], $spec['kode']);
        $this->assertSame($source['curriculum']['min_credits'], $spec['min_sks']);
        $this->assertSame($source['curriculum']['min_skm'], $spec['min_skm']);
        $this->assertSame($source['curriculum']['max_semesters'], $spec['maks_semester']);

        $fromFile = array_map(fn ($c) => ['kode' => $c[0], 'sks' => $c[2], 'semester' => $c[3], 'jenis' => $c[4], 'rumpun' => $c[5], 'prasyarat' => $c[6]], $source['courses']);
        $this->assertSame($fromFile, $spec['mata_kuliah']);

        $fromDb = Course::query()->orderBy('id')->get()->map(fn (Course $c) => [
            'kode' => $c->code, 'sks' => $c->credits, 'semester' => $c->recommended_semester, 'jenis' => $c->type, 'rumpun' => $c->cluster, 'prasyarat' => $c->prerequisites ?? [],
        ])->all();
        $this->assertSame($fromFile, $fromDb);
    }

    public function test_aturan_bersama_sama_dengan_aplikasi(): void
    {
        $this->seed(AdvisorSeeder::class);
        $shared = $this->spec()->shared();
        $regulations = app(RegulationService::class);

        $this->assertSame(GradeScale::POINTS, $shared['skala_nilai']);
        $this->assertEquals($regulations->value(RegulationParam::KEY_CREDIT_LIMITS), $shared['batas_sks_per_ip']);
        $this->assertSame($regulations->value(RegulationParam::KEY_CREDITS_PER_SEMESTER), $shared['target_sks_per_semester']);
        $this->assertSame(Cluster::COMPETENCIES, $shared['rumpun_kompetensi']);
        $this->assertSame(array_keys(PortfolioDocument::LEVELS), array_keys($shared['poin_tingkat_prestasi']));
        $this->assertSame(PortfolioDocument::STATUS_TERVERIFIKASI, $shared['status_dokumen_dihitung']);
        $this->assertSame(['rendah', 'sedang', 'tinggi'], $this->spec()->classCodes('risiko'));
        $this->assertCount(14, $this->spec()->featureNames('jalur'));
        $this->assertCount(12, $this->spec()->featureNames('risiko'));
    }

    /** Fixture uji kewajaran Python (Rani, Andi) harus sama dengan data dummy + seeder saat ini. */
    public function test_fixture_demo_sama_dengan_data_dummy_dan_seeder(): void
    {
        $this->userWithRole(Role::DOSEN);
        $fixture = json_decode(file_get_contents(dirname(__DIR__, 3).'/ai-service/tests/fixtures/demo_students.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($fixture['mahasiswa'] as $student) {
            User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => $student['nim']]);
        }
        $this->seed(AdvisorSeeder::class);

        foreach ($fixture['mahasiswa'] as $student) {
            $raw = RawStudent::fromProfile(AcademicProfile::query()->where('nim', $student['nim'])->firstOrFail());
            $this->assertSame(
                ['current_semester' => $student['current_semester'], 'history' => $student['history'], 'portfolio' => $student['portfolio']],
                $raw,
                $student['id'],
            );
        }
    }

    public function test_model_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->spec()->hash('model_lain');
    }
}
