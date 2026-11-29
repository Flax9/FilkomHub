<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Fallback berbasis aturan (ADV-AC-03.4, ADV-NF-07), identik dengan ai-service/app/rules.py dan
 * app/consistency.py (paritas: ai-service/tests/fixtures/rules_parity.json):
 *
 * - jalur  : jalur dengan rumpun utama = rumpun nilai_rumpun tertinggi (seri: urutan
 *            shared.rumpun_kompetensi). Tanpa probabilitas.
 * - risiko : aturan B.4 (tinggi / sedang / rendah), LALU aturan konsistensi label yang sama
 *            dengan ai-service, sehingga mode fallback tidak pernah memberi "rendah" yang mustahil.
 *            Catatan (evaluasi-model-a.md): aturan B.4 cenderung pesimis.
 */
class RuleOnlyAIAdapter implements AIAdapter
{
    /** Sama dengan RISK_RULE di ai-service/app/rules.py. */
    public const RISK_RULE = [
        'tinggi' => [['ipk_kumulatif', '<', 2.50], ['rasio_sks_lulus_target', '<', 0.75], ['n_mk_wajib_tertunda', '>=', 4]],
        'sedang' => [['ipk_kumulatif', '<', 3.00], ['n_mk_diulang', '>=', 2], ['tren_ip', '<', -0.15]],
    ];

    public function __construct(
        private readonly FeatureSpec $spec,
        private readonly LabelConsistency $consistency,
    ) {}

    public function predictCareer(FeatureVector $features, ?string $fallbackReason = null): CareerPrediction
    {
        [$code, $cluster, $value] = $this->careerRule($features->values);
        $labels = array_column($this->spec->model('jalur')['kelas'], 'label', 'kode');
        $featureLabels = array_column($this->spec->model('jalur')['fitur'], 'label', 'nama');

        return new CareerPrediction(
            source: self::SOURCE_RULE_ONLY,
            modelVersion: null,
            kelas: $code,
            label: $labels[$code],
            probabilitas: null,
            faktor: [['fitur' => "nilai_rumpun_{$cluster}", 'label' => $featureLabels["nilai_rumpun_{$cluster}"], 'nilai' => $value, 'aturan' => 'rumpun_nilai_tertinggi']],
            jalurKedua: null,
            peringatan: [],
            fallbackReason: $fallbackReason,
        );
    }

    /** @param list<RiskRequestItem> $items */
    public function predictRisk(array $items, ?string $fallbackReason = null): array
    {
        $labels = array_column($this->spec->model('risiko')['kelas'], 'label', 'kode');
        $rule = $this->consistency->rule()['nama'];

        return array_map(function (RiskRequestItem $item) use ($labels, $rule, $fallbackReason) {
            [$level, $conditions] = $this->riskRule($item->features->values);
            [$final, $reason] = $this->consistency->adjustLevel($level, $item->context);

            return new RiskPrediction(
                id: $item->id,
                source: self::SOURCE_RULE_ONLY,
                modelVersion: null,
                tingkat: $final,
                label: $labels[$final],
                probabilitas: null,
                jalurKeputusan: $conditions,
                penyesuaian: $reason === null ? null : [
                    'aturan' => $rule, 'alasan' => $reason, 'tingkat_sebelum' => $level, 'probabilitas_sebelum' => null,
                ],
                peringatan: [],
                fallbackReason: $fallbackReason,
            );
        }, array_values($items));
    }

    /**
     * @param  array<string, int|float>  $features
     * @return array{0: string, 1: string, 2: float} [kode jalur, rumpun, nilai]
     */
    public function careerRule(array $features): array
    {
        $top = null;
        foreach ($this->spec->shared()['rumpun_kompetensi'] as $cluster) {
            $value = (float) $features["nilai_rumpun_{$cluster}"];
            if ($top === null || $value > $top[1]) {
                $top = [$cluster, $value];
            }
        }
        foreach ($this->spec->model('jalur')['kelas'] as $kelas) {
            if ($kelas['rumpun_utama'] === $top[0]) {
                return [$kelas['kode'], $top[0], $top[1]];
            }
        }

        throw new \LogicException("Tidak ada jalur untuk rumpun {$top[0]}.");
    }

    /**
     * Aturan B.4 + kondisi yang terpenuhi (sama dengan risk_rule_explained di Python).
     *
     * @param  array<string, int|float>  $features
     * @return array{0: string, 1: list<array{fitur: string, operator: string, ambang: float, nilai: int|float}>}
     */
    public function riskRule(array $features): array
    {
        foreach (self::RISK_RULE as $level => $conditions) {
            $met = [];
            foreach ($conditions as [$name, $op, $threshold]) {
                $value = $features[$name];
                if ($op === '<' ? $value < $threshold : $value >= $threshold) {
                    $met[] = ['fitur' => $name, 'operator' => $op, 'ambang' => $threshold, 'nilai' => $value];
                }
            }
            if ($met !== []) {
                return [$level, $met];
            }
        }

        return ['rendah', []];
    }
}
