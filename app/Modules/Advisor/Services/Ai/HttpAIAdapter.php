<?php

namespace App\Modules\Advisor\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Adapter ke ai-service (config advisor.ai) dengan fallback ke RuleOnlyAIAdapter (ADV-NF-07).
 *
 * Dianggap gagal (fallback, fallback_reason dicatat) bila: flag mati, timeout atau koneksi
 * gagal, status non-2xx (termasuk 409 spec berbeda dan 422 fitur tidak valid), JSON tidak valid,
 * atau model_version / spec_sha256 tidak cocok. Kode fallback_reason:
 * ai_dimatikan | timeout | koneksi_gagal | http_<status> | json_tidak_valid | spec_tidak_cocok |
 * model_tidak_cocok, diikuti rincian setelah ": ".
 *
 * Hasil AI diteruskan utuh (faktor, jalur_keputusan, peringatan, penyesuaian); Laravel tidak
 * menerapkan ulang aturan konsistensi label pada mode ai karena ai-service sudah melakukannya.
 */
class HttpAIAdapter implements AIAdapter
{
    public function __construct(
        private readonly FeatureSpec $spec,
        private readonly RuleOnlyAIAdapter $fallback,
    ) {}

    public function predictCareer(FeatureVector $features): CareerPrediction
    {
        if (! $this->enabled()) {
            return $this->fallback->predictCareer($features, 'ai_dimatikan');
        }

        try {
            $body = $this->call('/predict/jalur', [
                'spec_sha256' => $this->spec->hash('jalur'),
                'fitur' => $features->values,
            ], (float) config('advisor.ai.timeout'));
            $this->checkModel('jalur', $body);

            $classes = $this->spec->classCodes('jalur');
            $this->expect(in_array($body['kelas'] ?? null, $classes, true), 'kelas tidak dikenal');
            $this->expect(is_array($body['probabilitas'] ?? null) && array_keys($body['probabilitas']) === $classes, 'probabilitas tidak lengkap');
            foreach (['faktor', 'peringatan'] as $key) {
                $this->expect(is_array($body[$key] ?? null) && array_is_list($body[$key]), "{$key} bukan daftar");
            }
            $this->expect(is_array($body['jalur_kedua'] ?? null), 'jalur_kedua tidak ada');

            return new CareerPrediction(
                source: self::SOURCE_AI,
                modelVersion: $body['model_version'],
                kelas: $body['kelas'],
                label: (string) ($body['label'] ?? $body['kelas']),
                probabilitas: array_map('floatval', $body['probabilitas']),
                faktor: $body['faktor'],
                jalurKedua: $body['jalur_kedua'],
                peringatan: $body['peringatan'],
                fallbackReason: null,
            );
        } catch (AiFailure $e) {
            return $this->fallback->predictCareer($features, $this->log('jalur', $e->getMessage()));
        }
    }

    /** @param list<RiskRequestItem> $items */
    public function predictRisk(array $items): array
    {
        $items = array_values($items);
        if ($items === []) {
            return [];
        }
        if (! $this->enabled()) {
            return $this->fallback->predictRisk($items, 'ai_dimatikan');
        }

        $results = [];
        foreach (array_chunk($items, max(1, (int) config('advisor.ai.batch_size'))) as $chunk) {
            try {
                $results = array_merge($results, $this->riskChunk($chunk));
            } catch (AiFailure $e) {
                // Gagal hanya untuk batch ini; batch lain tetap memakai AI bila berhasil.
                $results = array_merge($results, $this->fallback->predictRisk($chunk, $this->log('risiko', $e->getMessage())));
            }
        }

        return $results;
    }

    /**
     * @param  list<RiskRequestItem>  $chunk
     * @return list<RiskPrediction>
     */
    private function riskChunk(array $chunk): array
    {
        $body = $this->call('/predict/risiko', [
            'spec_sha256' => $this->spec->hash('risiko'),
            'items' => array_map(fn (RiskRequestItem $i) => [
                'id' => $i->id, 'fitur' => $i->features->values, 'konteks' => $i->context,
            ], $chunk),
        ], (float) config('advisor.ai.batch_timeout'));
        $this->checkModel('risiko', $body);

        $hasil = $body['hasil'] ?? null;
        $this->expect(is_array($hasil) && array_is_list($hasil) && count($hasil) === count($chunk), 'jumlah hasil tidak sama dengan permintaan');
        $classes = $this->spec->classCodes('risiko');

        $out = [];
        foreach ($chunk as $i => $item) {
            $h = $hasil[$i];
            $this->expect(($h['id'] ?? null) === $item->id, "urutan/id hasil tidak cocok ({$item->id})");
            $this->expect(in_array($h['tingkat'] ?? null, $classes, true), 'tingkat tidak dikenal');
            $this->expect(is_array($h['probabilitas'] ?? null) && array_keys($h['probabilitas']) === $classes, 'probabilitas tidak lengkap');
            foreach (['jalur_keputusan', 'peringatan'] as $key) {
                $this->expect(is_array($h[$key] ?? null) && array_is_list($h[$key]), "{$key} bukan daftar");
            }
            $this->expect(array_key_exists('penyesuaian', $h) && ($h['penyesuaian'] === null || is_array($h['penyesuaian'])), 'penyesuaian tidak valid');

            $out[] = new RiskPrediction(
                id: $item->id,
                source: self::SOURCE_AI,
                modelVersion: $body['model_version'],
                tingkat: $h['tingkat'],
                label: (string) ($h['label'] ?? $h['tingkat']),
                probabilitas: array_map('floatval', $h['probabilitas']),
                jalurKeputusan: $h['jalur_keputusan'],
                penyesuaian: $h['penyesuaian'],
                peringatan: $h['peringatan'],
                fallbackReason: null,
            );
        }

        return $out;
    }

    private function enabled(): bool
    {
        return (bool) config('advisor.ai.enabled');
    }

    /** @return array<string, mixed> */
    private function call(string $path, array $payload, float $timeout): array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout((float) config('advisor.ai.connect_timeout'))
                ->timeout($timeout)
                ->post(config('advisor.ai.url').$path, $payload);
        } catch (ConnectionException $e) {
            $msg = $e->getMessage();
            $timedOut = str_contains(strtolower($msg), 'timed out') || str_contains($msg, 'cURL error 28');
            throw new AiFailure(($timedOut ? 'timeout: ' : 'koneksi_gagal: ').$msg);
        } catch (Throwable $e) {
            throw new AiFailure('koneksi_gagal: '.$e->getMessage());
        }

        if (! $response->successful()) {
            throw new AiFailure("http_{$response->status()}: ".$this->detail($response));
        }

        $body = json_decode($response->body(), true);
        if (! is_array($body)) {
            throw new AiFailure('json_tidak_valid: '.json_last_error_msg());
        }

        return $body;
    }

    /** @param array<string, mixed> $body */
    private function checkModel(string $model, array $body): void
    {
        $expected = $this->spec->hash($model);
        if (($body['spec_sha256'] ?? null) !== $expected) {
            throw new AiFailure('spec_tidak_cocok: '.substr((string) ($body['spec_sha256'] ?? '-'), 0, 12).' != '.substr($expected, 0, 12));
        }
        $version = config("advisor.ai.model_versions.{$model}");
        if (! is_string($body['model_version'] ?? null) || ($version && $body['model_version'] !== $version)) {
            throw new AiFailure('model_tidak_cocok: '.($body['model_version'] ?? '-')." != {$version}");
        }
    }

    private function expect(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new AiFailure("json_tidak_valid: {$message}");
        }
    }

    private function detail(Response $response): string
    {
        $detail = $response->json('detail');

        return mb_substr(is_string($detail) ? $detail : json_encode($detail ?? $response->body()), 0, 300);
    }

    private function log(string $model, string $reason): string
    {
        Log::warning('Advisor AI fallback ke rule_only.', ['model' => $model, 'alasan' => $reason]);

        return $reason;
    }
}
