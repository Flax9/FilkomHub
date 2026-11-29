<?php

namespace App\Modules\Advisor\Services\Ai;

use InvalidArgumentException;

/**
 * Spesifikasi fitur bersama Laravel dan ai-service (ai-service/feature_spec.json).
 *
 * Hash per model = sha256 JSON kanonik {spec_version, shared, model}, sama dengan
 * ai-service/app/spec.py: kunci objek diurutkan, tanpa spasi, Unicode dan garis miring tidak
 * di-escape, pecahan nol dipertahankan (4.0). Hash dikirim ke ai-service agar model yang dilatih
 * dengan spec lain ditolak (mencegah training-serving skew).
 */
final class FeatureSpec
{
    public const MODELS = ['jalur', 'risiko'];

    /** @param array<string, mixed> $spec */
    public function __construct(private readonly array $spec) {}

    public static function fromFile(string $path): self
    {
        return new self(json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR));
    }

    public function version(): string
    {
        return $this->spec['spec_version'];
    }

    /** @return array<string, mixed> */
    public function shared(): array
    {
        return $this->spec['shared'];
    }

    /** @return array<string, mixed> */
    public function model(string $model): array
    {
        if (! isset($this->spec['models'][$model])) {
            throw new InvalidArgumentException("Model tidak dikenal: {$model}");
        }

        return $this->spec['models'][$model];
    }

    /** @return list<string> */
    public function featureNames(string $model): array
    {
        return array_column($this->model($model)['fitur'], 'nama');
    }

    /**
     * Fitur bilangan bulat (cacah): min di spec ditulis tanpa pecahan (0, bukan 0.0).
     *
     * @return list<string>
     */
    public function integerFeatures(string $model): array
    {
        return array_values(array_column(
            array_filter($this->model($model)['fitur'], fn (array $f) => is_int($f['min']) && is_int($f['max'])),
            'nama',
        ));
    }

    /** @return list<string> */
    public function classCodes(string $model): array
    {
        return array_column($this->model($model)['kelas'], 'kode');
    }

    /** @return array<string, array{kode: string, sks: int, semester: int, jenis: string, rumpun: string, prasyarat: list<string>}> */
    public function catalog(): array
    {
        return array_column($this->spec['shared']['kurikulum']['mata_kuliah'], null, 'kode');
    }

    public function hash(string $model): string
    {
        return hash('sha256', self::canonical([
            'spec_version' => $this->spec['spec_version'],
            'shared' => $this->spec['shared'],
            'model' => $this->model($model),
        ]));
    }

    public static function canonical(mixed $value): string
    {
        return json_encode(self::sortKeys($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    private static function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $value = array_map(self::sortKeys(...), $value);
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
