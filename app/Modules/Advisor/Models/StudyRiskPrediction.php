<?php

namespace App\Modules\Advisor\Models;

use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\FallbackReason;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prediksi risiko studi Model A = model + aturan konsistensi label (C-3 T8). Pelengkap early warning
 * (aturan pada kondisi sekarang); prediksi ini TIDAK mengirim notifikasi. Satu baris per
 * (profil, semester), diperbarui setiap sinkron berhasil.
 */
class StudyRiskPrediction extends Model
{
    public const LEVELS = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'];

    public const TONES = ['rendah' => 'ok', 'sedang' => 'warn', 'tinggi' => 'bad'];

    protected $table = 'advisor.risk_predictions';

    protected $fillable = [
        'profile_id', 'student_id', 'semester', 'source', 'model_version', 'level', 'probabilities',
        'decision_path', 'adjustment', 'warnings', 'features', 'context', 'fallback_code', 'fallback_detail', 'predicted_at',
    ];

    protected function casts(): array
    {
        return [
            'probabilities' => 'array', 'decision_path' => 'array', 'adjustment' => 'array', 'warnings' => 'array',
            'features' => 'array', 'context' => 'array', 'predicted_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AcademicProfile::class, 'profile_id');
    }

    public function isAi(): bool
    {
        return $this->source === AIAdapter::SOURCE_AI;
    }

    public function label(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function tone(): string
    {
        return self::TONES[$this->level] ?? 'idle';
    }

    /** Keyakinan = probabilitas tingkat terprediksi (hanya mode ai). */
    public function confidence(): ?float
    {
        return $this->probabilities[$this->level] ?? null;
    }

    /** Kalimat ramah untuk sumber; tidak memuat detail teknis fallback. */
    public function sourceMessage(): string
    {
        return $this->isAi()
            ? "Sumber: model AI ({$this->model_version}) + aturan konsistensi label."
            : FallbackReason::message($this->fallback_code);
    }

    /**
     * Maksimal 3 faktor dari jalur keputusan (ai) atau kondisi aturan (rule_only), berlabel Indonesia.
     *
     * @return list<string>
     */
    public function factorSentences(FeatureSpec $spec, int $max = 3): array
    {
        $labels = array_column($spec->model('risiko')['fitur'], 'label', 'nama');
        $integers = $spec->integerFeatures('risiko');

        return array_map(function (array $step) use ($labels, $integers) {
            $op = $step['arah'] ?? $step['operator'] ?? '';
            $label = $step['label'] ?? $labels[$step['fitur']] ?? $step['fitur'];
            [$word, $threshold] = self::condition($op, (float) $step['ambang'], in_array($step['fitur'], $integers, true));

            return sprintf('%s %s — %s %s', $label, self::num($step['nilai']), $word, self::num($threshold));
        }, array_slice($this->decision_path ?? [], 0, $max));
    }

    /**
     * Kata dan ambang yang ditampilkan. Fitur bilangan bulat memakai ambang bulat setara
     * (DEF-ADV-014): x <= 4,5 -> "tidak lebih dari 4"; x > 4,5 -> "minimal 5"; x < 2 -> "tidak lebih dari 1".
     *
     * @return array{0: string, 1: float}
     */
    public static function condition(string $op, float $threshold, bool $integer): array
    {
        if ($integer) {
            return match ($op) {
                '<=' => ['tidak lebih dari', floor($threshold)],
                '<' => ['tidak lebih dari', ceil($threshold) - 1],
                '>' => ['minimal', floor($threshold) + 1],
                '>=' => ['minimal', ceil($threshold)],
                default => [$op, $threshold],
            };
        }

        return [['<=' => 'di bawah batas', '<' => 'di bawah batas', '>' => 'di atas batas', '>=' => 'mencapai batas'][$op] ?? $op, $threshold];
    }

    /**
     * Probabilitas ketiga tingkat untuk batang (hanya mode ai), urutan Rendah, Sedang, Tinggi.
     *
     * @return list<array{kode: string, label: string, persen: int, terpilih: bool, tone: string}>
     */
    public function levelBars(): array
    {
        if (! $this->isAi() || ! is_array($this->probabilities)) {
            return [];
        }

        return array_map(fn (string $code) => [
            'kode' => $code,
            'label' => self::LEVELS[$code],
            'persen' => (int) round(((float) ($this->probabilities[$code] ?? 0)) * 100),
            'terpilih' => $code === $this->level,
            'tone' => self::TONES[$code],
        ], array_keys(self::LEVELS));
    }

    /** Alasan penyesuaian untuk tampilan: "<=" ditulis "≤" (teks tersimpan tetap sama dengan Python). */
    public function adjustmentReason(): ?string
    {
        $reason = $this->adjustment['alasan'] ?? null;

        return $reason === null ? null : str_replace(['<=', '>='], ['≤', '≥'], $reason);
    }

    /** @return list<string> label fitur yang berada di luar rentang data latih */
    public function warningLabels(): array
    {
        return array_values(array_map(fn ($w) => $w['label'] ?? $w['fitur'], $this->warnings ?? []));
    }

    private static function num(int|float $v): string
    {
        return floor((float) $v) == (float) $v ? number_format((float) $v, 0, ',', '.') : number_format((float) $v, 2, ',', '.');
    }
}
