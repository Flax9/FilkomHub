<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\CareerFeatureExtractor;
use App\Modules\Advisor\Services\Ai\RiskFeatureExtractor;
use App\Modules\Advisor\Services\Ai\RiskRequestItem;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Throwable;

/**
 * Integrasi Laravel -> ai-service SUNGGUHAN (C-3 T7). Otomatis di-skip bila ai-service tidak
 * dapat dihubungi (mis. di luar Docker). Data: akun demo (ai-service/tests/fixtures/demo_students.json),
 * fitur dan konteks dihitung extractor PHP.
 */
class AiServiceIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => env('ADVISOR_AI_URL', 'http://ai-service:8000')]);

        try {
            $ok = Http::connectTimeout(1)->timeout(2)->get(config('advisor.ai.url').'/health')->successful();
        } catch (Throwable) {
            $ok = false;
        }
        if (! $ok) {
            $this->markTestSkipped('ai-service tidak tersedia di '.config('advisor.ai.url'));
        }
    }

    private function demo(string $id): array
    {
        $all = json_decode(file_get_contents(dirname(__DIR__, 3).'/ai-service/tests/fixtures/demo_students.json'), true, 512, JSON_THROW_ON_ERROR);

        return collect($all['mahasiswa'])->firstWhere('id', $id);
    }

    public function test_jalur_dan_risiko_dari_ai_service_sungguhan(): void
    {
        $adapter = app(AIAdapter::class);
        $rani = $this->demo('rani');
        $andi = $this->demo('andi');

        $career = $adapter->predictCareer(app(CareerFeatureExtractor::class)->extract($rani));
        $this->assertSame('ai', $career->source, (string) $career->fallbackReason);
        $this->assertSame('career-b-v2', $career->modelVersion);
        $this->assertSame('data_ai', $career->kelas);
        $this->assertCount(5, $career->probabilitas);
        $this->assertNotEmpty($career->faktor);

        $risk = app(RiskFeatureExtractor::class);
        [$r, $a] = $adapter->predictRisk([
            new RiskRequestItem('rani', $risk->extract($rani), $risk->context($rani)),
            new RiskRequestItem('andi', $risk->extract($andi), $risk->context($andi)),
        ]);

        $this->assertSame('ai', $r->source, (string) $r->fallbackReason);
        $this->assertSame('risk-a-v2', $r->modelVersion);
        $this->assertSame('sedang', $r->tingkat);                                   // DEF-ADV-012
        $this->assertSame('konsistensi_label', $r->penyesuaian['aturan']);
        $this->assertSame('rendah', $r->penyesuaian['tingkat_sebelum']);
        $this->assertStringContainsString('131 < 144', $r->penyesuaian['alasan']);

        $this->assertSame('sedang', $a->tingkat);
        $this->assertSame(['semester_selesai'], array_column($a->peringatan, 'fitur'));  // smt 12 > p99 11
    }
}
