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
        $words = ['<=' => 'tidak lebih dari', '>' => 'di atas', '<' => 'di bawah', '>=' => 'minimal'];

        return array_map(function (array $step) use ($labels, $words) {
            $op = $step['arah'] ?? $step['operator'] ?? '';
            $label = $step['label'] ?? $labels[$step['fitur']] ?? $step['fitur'];

            return sprintf('%s: %s (%s %s)', $label, self::num($step['nilai']), $words[$op] ?? $op, self::num($step['ambang']));
        }, array_slice($this->decision_path ?? [], 0, $max));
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
