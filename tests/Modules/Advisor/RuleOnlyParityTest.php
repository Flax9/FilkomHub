<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\Ai\FeatureVector;
use App\Modules\Advisor\Services\Ai\LabelConsistency;
use App\Modules\Advisor\Services\Ai\RiskRequestItem;
use App\Modules\Advisor\Services\Ai\RuleOnlyAIAdapter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Paritas aturan fallback rule_only PHP <-> Python untuk ketiga aturan (C-3 T7):
 * jalur rumpun nilai tertinggi (app.rules.career_rule), risiko B.4 (app.rules.risk_rule_explained),
 * dan aturan konsistensi label (app.consistency). Acuan: ai-service/tests/fixtures/rules_parity.json,
 * dihasilkan python -m app.fixture_tool dan dijaga pytest (test_consistency.py).
 */
class RuleOnlyParityTest extends TestCase
{
    private static function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__, 3).'/ai-service/tests/fixtures/rules_parity.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    private function adapter(): RuleOnlyAIAdapter
    {
        return app(RuleOnlyAIAdapter::class);
    }

    public static function careerCases(): array
    {
        return collect(self::fixture()['jalur'])->mapWithKeys(fn ($c) => [$c['id'] => [$c['id']]])->all();
    }

    public static function riskCases(): array
    {
        return collect(self::fixture()['risiko'])->mapWithKeys(fn ($c) => [$c['id'] => [$c['id']]])->all();
    }

    #[DataProvider('careerCases')]
    public function test_aturan_jalur_rumpun_tertinggi_sama_dengan_python(string $id): void
    {
        $case = collect(self::fixture()['jalur'])->firstWhere('id', $id);
        $spec = app(FeatureSpec::class);

        $this->assertSame($case['expected'], $this->adapter()->careerRule($case['fitur'])[0]);

        $p = $this->adapter()->predictCareer(new FeatureVector('jalur', $case['fitur'], $spec->hash('jalur')), 'ai_dimatikan');
        $this->assertSame('rule_only', $p->source);
        $this->assertSame($case['expected'], $p->kelas);
        $this->assertNull($p->probabilitas);
        $this->assertSame('ai_dimatikan', $p->fallbackReason);
    }

    #[DataProvider('riskCases')]
    public function test_aturan_risiko_dan_konsistensi_label_sama_dengan_python(string $id): void
    {
        $case = collect(self::fixture()['risiko'])->firstWhere('id', $id);
        $e = $case['expected'];

        [$level, $conditions] = $this->adapter()->riskRule($case['fitur']);
        $this->assertSame($e['tingkat_aturan'], $level);
        $this->assertEquals($e['kondisi'], $conditions);
        $this->assertSame($e['alasan_konsistensi'], app(LabelConsistency::class)->applies($case['konteks']));

        $spec = app(FeatureSpec::class);
        [$p] = $this->adapter()->predictRisk([new RiskRequestItem($id, new FeatureVector('risiko', $case['fitur'], $spec->hash('risiko')), $case['konteks'])]);
        $this->assertSame($e['tingkat'], $p->tingkat);
        $this->assertSame('rule_only', $p->source);
        $this->assertEquals($e['kondisi'], $p->jalurKeputusan);
        if ($e['alasan_konsistensi'] === null) {
            $this->assertNull($p->penyesuaian);
        } else {
            $this->assertSame(['aturan' => 'konsistensi_label', 'alasan' => $e['alasan_konsistensi'], 'tingkat_sebelum' => $e['tingkat_aturan'], 'probabilitas_sebelum' => null], $p->penyesuaian);
        }
    }

    public function test_fallback_tidak_pernah_memberi_rendah_yang_mustahil(): void
    {
        foreach (self::fixture()['risiko'] as $case) {
            if ($case['expected']['alasan_konsistensi'] !== null) {
                $this->assertNotSame('rendah', $case['expected']['tingkat'], $case['id']);
            }
        }
    }
}
