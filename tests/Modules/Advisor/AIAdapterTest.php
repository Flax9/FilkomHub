<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\Ai\FeatureVector;
use App\Modules\Advisor\Services\Ai\HttpAIAdapter;
use App\Modules\Advisor\Services\Ai\RiskRequestItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Adapter AI + feature flag + fallback (C-3 T7; ADV-NF-07, ADV-AC-03.4, ADV-NF-01).
 * ai-service dipalsukan dengan Http::fake; tes terhadap layanan sungguhan ada di
 * AiServiceIntegrationTest (otomatis di-skip bila layanan tidak tersedia).
 */
class AIAdapterTest extends TestCase
{
    private const URL = 'http://ai-service.test';

    private FeatureSpec $spec;

    protected function setUp(): void
    {
        parent::setUp();
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL, 'advisor.ai.batch_size' => 200]);
        $this->spec = app(FeatureSpec::class);
    }

    private function adapter(): AIAdapter
    {
        return app(AIAdapter::class);
    }

    private function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__, 3).'/ai-service/tests/fixtures/feature_parity.json'), true, 512, JSON_THROW_ON_ERROR)['mahasiswa'][0];
    }

    private function career(): FeatureVector
    {
        return new FeatureVector('jalur', $this->fixture()['expected']['jalur'], $this->spec->hash('jalur'));
    }

    /** @return list<RiskRequestItem> */
    private function riskItems(int $n = 2): array
    {
        $f = $this->fixture()['expected'];
        $items = [];
        for ($i = 0; $i < $n; $i++) {
            // Item genap: konteks semester 6 (aturan tidak berlaku); ganjil: pola Rani (aturan berlaku).
            $ctx = $i % 2 === 0 ? $f['konteks_risiko'] : ['semester_berjalan' => 9, 'sks_lulus' => 125, 'sks_berjalan' => 6];
            $items[] = new RiskRequestItem("m{$i}", new FeatureVector('risiko', $f['risiko'], $this->spec->hash('risiko')), $ctx);
        }

        return $items;
    }

    /** Muatan setelah round-trip JSON (Http::response tidak mempertahankan pecahan nol 4.0). */
    private static function wire(array $body): array
    {
        return json_decode(json_encode($body), true);
    }

    private function careerBody(array $override = []): array
    {
        return array_replace([
            'model_version' => 'career-b-v2',
            'spec_sha256' => $this->spec->hash('jalur'),
            'kelas' => 'data_ai',
            'label' => 'Data/AI',
            'probabilitas' => ['software_engineering' => 0.2, 'data_ai' => 0.55, 'jaringan_keamanan' => 0.05, 'sistem_informasi' => 0.15, 'uiux' => 0.05],
            'faktor' => [['fitur' => 'nilai_rumpun_data_ai', 'label' => 'Nilai rumpun Data & AI', 'nilai' => 4.0, 'kontribusi' => 2.1]],
            'peringatan' => [['fitur' => 'n_sertifikat_uiux', 'label' => 'Sertifikat UI/UX', 'nilai' => 9, 'p1' => 0.0, 'p99' => 4.0, 'arah' => 'di atas']],
            'jalur_kedua' => ['kelas' => 'software_engineering', 'probabilitas' => 0.2, 'selisih_probabilitas' => 0.35, 'faktor_pembeda' => []],
        ], $override);
    }

    private function riskBody(array $ids, array $override = []): array
    {
        return array_replace([
            'model_version' => 'risk-a-v2',
            'spec_sha256' => $this->spec->hash('risiko'),
            'hasil' => array_map(fn ($id) => [
                'id' => $id, 'tingkat' => 'sedang', 'label' => 'Sedang',
                'probabilitas' => ['rendah' => 0.0, 'sedang' => 0.7033, 'tinggi' => 0.2967],
                'penyesuaian' => ['aturan' => 'konsistensi_label', 'alasan' => 'Semester berjalan 9 dan SKS lulus 125 + SKS berjalan 6 = 131 < 144: lulus <= semester 9 tidak lagi mungkin.',
                    'tingkat_sebelum' => 'rendah', 'probabilitas_sebelum' => ['rendah' => 0.8794, 'sedang' => 0.0848, 'tinggi' => 0.0358]],
                'jalur_keputusan' => [['fitur' => 'ip_rata_3_terakhir', 'label' => 'Rata-rata IP 3 semester terakhir', 'ambang' => 2.4217, 'nilai' => 3.66, 'arah' => '>']],
                'peringatan' => [['fitur' => 'semester_selesai', 'label' => 'Semester yang sudah ditempuh', 'nilai' => 12, 'p1' => 2.0, 'p99' => 11.0, 'arah' => 'di atas']],
            ], $ids),
        ], $override);
    }

    // ---------- konfigurasi ----------

    public function test_konfigurasi_bawaan_flag_menyala_dan_timeout(): void
    {
        // DEF-ADV-022: bawaan menyala dan URL ai-service Docker (dibaca dari sumber, karena env
        // container dapat menimpa); tes unit tetap mematikan AI (AdvisorServiceProvider).
        $source = (string) file_get_contents(base_path('app/Modules/Advisor/config/advisor.php'));
        $this->assertStringContainsString("env('ADVISOR_AI_ENABLED', true)", $source);
        $this->assertStringContainsString("env('ADVISOR_AI_URL', 'http://ai-service:8000')", $source);

        // DEF-ADV-016: jalur 3 dtk + connect 1 dtk; batch risiko tetap 20 dtk.
        $config = require base_path('app/Modules/Advisor/config/advisor.php');
        $this->assertSame(3.0, (float) $config['ai']['timeout']);
        $this->assertSame(1.0, (float) $config['ai']['connect_timeout']);
        $this->assertSame(20.0, (float) $config['ai']['batch_timeout']);
        $this->assertSame(['jalur' => 'career-b-v2', 'risiko' => 'risk-a-v2'], $config['ai']['model_versions']);
        $this->assertInstanceOf(HttpAIAdapter::class, app(AIAdapter::class));
    }

    // ---------- predictCareer ----------

    public function test_jalur_sukses_meneruskan_hasil_ai_utuh(): void
    {
        // Bandingkan dengan muatan setelah melewati jaringan (JSON), yang benar-benar diterima adapter.
        $body = self::wire($this->careerBody());
        Http::fake([self::URL.'/predict/jalur' => Http::response($body)]);

        $p = $this->adapter()->predictCareer($this->career());

        $this->assertSame('ai', $p->source);
        $this->assertTrue($p->isAi());
        $this->assertNull($p->fallbackReason);
        $this->assertSame('career-b-v2', $p->modelVersion);
        $this->assertSame('data_ai', $p->kelas);
        $this->assertSame($body['probabilitas'], $p->probabilitas);
        $this->assertSame($body['faktor'], $p->faktor);
        $this->assertSame($body['peringatan'], $p->peringatan);   // peringatan diteruskan utuh
        $this->assertSame($body['jalur_kedua'], $p->jalurKedua);

        Http::assertSent(fn (Request $r) => $r->url() === self::URL.'/predict/jalur'
            && $r['spec_sha256'] === $this->spec->hash('jalur')
            && $r['fitur'] === $this->career()->values);
    }

    public static function failures(): array
    {
        return [
            'timeout' => ['timeout', fn () => throw new ConnectionException('cURL error 28: Operation timed out after 5001 milliseconds')],
            'koneksi gagal' => ['koneksi_gagal', fn () => throw new ConnectionException('cURL error 6: Could not resolve host: ai-service')],
            'status 500' => ['http_500', fn () => Http::response('Internal Server Error', 500)],
            'status 409 spec berbeda' => ['http_409', fn () => Http::response(['detail' => 'spec_sha256 tidak cocok'], 409)],
            'status 422 fitur tidak valid' => ['http_422', fn () => Http::response(['detail' => 'Fitur tidak sesuai spec'], 422)],
            'JSON rusak' => ['json_tidak_valid', fn () => Http::response('{bukan json', 200, ['Content-Type' => 'application/json'])],
        ];
    }

    #[DataProvider('failures')]
    public function test_jalur_gagal_memakai_fallback_dengan_alasan(string $code, \Closure $respond): void
    {
        Http::fake([self::URL.'/*' => $respond]);

        $p = $this->adapter()->predictCareer($this->career());

        $this->assertSame('rule_only', $p->source);
        $this->assertStringStartsWith($code, $p->fallbackReason);
        $this->assertSame('data_ai', $p->kelas);   // rumpun nilai tertinggi fixture = data_ai
        $this->assertNull($p->probabilitas);
        $this->assertSame([], $p->peringatan);
    }

    public static function careerContractCases(): array
    {
        return [
            'spec berbeda' => ['spec_tidak_cocok', ['spec_sha256' => str_repeat('0', 64)]],
            'versi model lain' => ['model_tidak_cocok', ['model_version' => 'career-b-v1']],
            'kelas tidak dikenal' => ['json_tidak_valid: kelas', ['kelas' => 'astronot']],
            'probabilitas tidak lengkap' => ['json_tidak_valid: probabilitas', ['probabilitas' => ['data_ai' => 1.0]]],
            'peringatan bukan daftar' => ['json_tidak_valid: peringatan', ['peringatan' => 'tidak ada']],
        ];
    }

    #[DataProvider('careerContractCases')]
    public function test_jalur_respons_tidak_sesuai_kontrak_memakai_fallback(string $code, array $override): void
    {
        Http::fake([self::URL.'/*' => Http::response($this->careerBody($override))]);

        $p = $this->adapter()->predictCareer($this->career());

        $this->assertSame('rule_only', $p->source);
        $this->assertStringStartsWith($code, $p->fallbackReason);
    }

    /**
     * DEF-ADV-013 / ADV-NF-01: ai-service macet (koneksi diterima, tidak pernah menjawab).
     * Fallback harus selesai di bawah 5 detik (timeout jalur 4 detik).
     */
    public function test_jalur_service_macet_fallback_di_bawah_5_detik(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($server, $errstr);
        config(['advisor.ai.url' => 'http://'.stream_socket_get_name($server, false)]);

        $start = microtime(true);
        $p = $this->adapter()->predictCareer($this->career());
        $elapsed = microtime(true) - $start;
        fclose($server);

        $this->assertSame('rule_only', $p->source);
        $this->assertStringStartsWith('timeout', $p->fallbackReason);
        $this->assertGreaterThanOrEqual(2.9, $elapsed);                 // timeout jalur 3 dtk (DEF-ADV-016)
        $this->assertLessThan(4.0, $elapsed, "Fallback {$elapsed} dtk melewati batas 3 dtk + connect.");
    }

    public function test_jalur_flag_mati_tanpa_request_http(): void
    {
        config(['advisor.ai.enabled' => false]);
        Http::fake();

        $p = $this->adapter()->predictCareer($this->career());

        $this->assertSame('rule_only', $p->source);
        $this->assertSame('ai_dimatikan', $p->fallbackReason);
        Http::assertNothingSent();
    }

    // ---------- predictRisk ----------

    public function test_risiko_sukses_meneruskan_penyesuaian_dan_peringatan_utuh(): void
    {
        $items = $this->riskItems(2);
        $body = self::wire($this->riskBody(['m0', 'm1']));
        Http::fake([self::URL.'/predict/risiko' => Http::response($body)]);

        $out = $this->adapter()->predictRisk($items);

        $this->assertCount(2, $out);
        foreach ($out as $i => $p) {
            $this->assertSame("m{$i}", $p->id);
            $this->assertSame('ai', $p->source);
            $this->assertSame('risk-a-v2', $p->modelVersion);
            $this->assertSame('sedang', $p->tingkat);
            $this->assertSame($body['hasil'][$i]['penyesuaian'], $p->penyesuaian);       // penyesuaian utuh
            $this->assertSame($body['hasil'][$i]['peringatan'], $p->peringatan);         // peringatan utuh
            $this->assertSame($body['hasil'][$i]['jalur_keputusan'], $p->jalurKeputusan);
            $this->assertEquals($body['hasil'][$i]['probabilitas'], $p->probabilitas); // dinormalkan ke float
        }

        Http::assertSent(fn (Request $r) => $r['spec_sha256'] === $this->spec->hash('risiko')
            && $r['items'][0]['konteks'] === $items[0]->context
            && $r['items'][1]['konteks'] === ['semester_berjalan' => 9, 'sks_lulus' => 125, 'sks_berjalan' => 6]
            && $r['items'][1]['fitur'] === $items[1]->features->values);
    }

    #[DataProvider('failures')]
    public function test_risiko_gagal_memakai_fallback_dengan_aturan_konsistensi(string $code, \Closure $respond): void
    {
        Http::fake([self::URL.'/*' => $respond]);

        [$early, $late] = $this->adapter()->predictRisk($this->riskItems(2));

        foreach ([$early, $late] as $p) {
            $this->assertSame('rule_only', $p->source);
            $this->assertStringStartsWith($code, $p->fallbackReason);
            $this->assertNull($p->probabilitas);
        }
        // Fixture: IPK 3,28 -> aturan B.4 "sedang"; konteks Rani -> aturan konsistensi tetap tercatat.
        $this->assertNull($early->penyesuaian);
        $this->assertSame('konsistensi_label', $late->penyesuaian['aturan']);
        $this->assertNotSame('rendah', $late->tingkat);
    }

    public static function riskContractCases(): array
    {
        return [
            'spec berbeda' => ['spec_tidak_cocok', ['m0', 'm1'], ['spec_sha256' => 'x']],
            'versi model lain' => ['model_tidak_cocok', ['m0', 'm1'], ['model_version' => 'risk-a-v1']],
            'jumlah hasil kurang' => ['json_tidak_valid: jumlah', ['m0'], []],
            'urutan id tertukar' => ['json_tidak_valid: urutan', ['m1', 'm0'], []],
        ];
    }

    #[DataProvider('riskContractCases')]
    public function test_risiko_respons_tidak_sesuai_kontrak_memakai_fallback(string $code, array $ids, array $override): void
    {
        Http::fake([self::URL.'/*' => Http::response($this->riskBody($ids, $override))]);

        $out = $this->adapter()->predictRisk($this->riskItems(2));

        $this->assertSame(['rule_only', 'rule_only'], array_map(fn ($p) => $p->source, $out));
        $this->assertStringStartsWith($code, $out[0]->fallbackReason);
    }

    public function test_risiko_dibagi_per_batch_dan_kegagalan_hanya_memengaruhi_batchnya(): void
    {
        config(['advisor.ai.batch_size' => 2]);
        $items = $this->riskItems(5);
        $calls = 0;
        Http::fake([self::URL.'/predict/risiko' => function (Request $r) use (&$calls) {
            $calls++;
            if ($calls === 2) {
                return Http::response('down', 503);
            }

            return Http::response($this->riskBody(array_column($r['items'], 'id')));
        }]);

        $out = $this->adapter()->predictRisk($items);

        $this->assertSame(3, $calls);
        $this->assertSame(['m0', 'm1', 'm2', 'm3', 'm4'], array_map(fn ($p) => $p->id, $out));
        $this->assertSame(['ai', 'ai', 'rule_only', 'rule_only', 'ai'], array_map(fn ($p) => $p->source, $out));
        $this->assertStringStartsWith('http_503', $out[2]->fallbackReason);
    }

    public function test_risiko_flag_mati_dan_daftar_kosong(): void
    {
        config(['advisor.ai.enabled' => false]);
        Http::fake();

        $out = $this->adapter()->predictRisk($this->riskItems(2));
        $this->assertSame(['ai_dimatikan', 'ai_dimatikan'], array_map(fn ($p) => $p->fallbackReason, $out));
        $this->assertSame([], $this->adapter()->predictRisk([]));
        Http::assertNothingSent();
    }
}
