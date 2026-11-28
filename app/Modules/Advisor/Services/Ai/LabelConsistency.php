<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Aturan konsistensi label Model A (DEF-ADV-012), identik dengan ai-service/app/consistency.py
 * (paritas: ai-service/tests/fixtures/rules_parity.json). Dipakai mode rule_only; pada mode ai,
 * aturan sudah diterapkan ai-service dan hasilnya diteruskan lewat "penyesuaian".
 *
 * Label rendah = lulus <= semester_rendah_maks. Mustahil bila semester berjalan lebih besar, atau
 * sama dan SKS lulus + SKS berjalan < min_sks.
 */
final class LabelConsistency
{
    public function __construct(private readonly FeatureSpec $spec) {}

    /** @return array{nama: string, kelas_dinolkan: string, semester_rendah_maks: int, min_sks: int} */
    public function rule(): array
    {
        $r = $this->spec->model('risiko')['aturan_konsistensi'];

        return [
            'nama' => $r['nama'],
            'kelas_dinolkan' => $r['kelas_dinolkan'],
            'semester_rendah_maks' => (int) $r['semester_rendah_maks'],
            'min_sks' => (int) $this->spec->shared()['kurikulum']['min_sks'],
        ];
    }

    /**
     * Alasan aturan berlaku (kalimat sama persis dengan Python), atau null.
     *
     * @param  array{semester_berjalan: int, sks_lulus: int, sks_berjalan: int}  $context
     */
    public function applies(array $context): ?string
    {
        $r = $this->rule();
        $sem = (int) $context['semester_berjalan'];
        $lim = $r['semester_rendah_maks'];
        if ($sem > $lim) {
            return "Semester berjalan {$sem} > {$lim}: lulus <= semester {$lim} tidak lagi mungkin.";
        }
        $total = (int) $context['sks_lulus'] + (int) $context['sks_berjalan'];
        if ($sem === $lim && $total < $r['min_sks']) {
            return "Semester berjalan {$sem} dan SKS lulus {$context['sks_lulus']} + SKS berjalan "
                ."{$context['sks_berjalan']} = {$total} < {$r['min_sks']}: lulus <= semester {$lim} tidak lagi mungkin.";
        }

        return null;
    }

    /**
     * Tingkat setelah aturan untuk hasil satu kelas (mode rule_only): kelas yang dinolkan pindah
     * ke kelas berikutnya, sama dengan Python untuk probabilitas satu-hot.
     *
     * @param  array{semester_berjalan: int, sks_lulus: int, sks_berjalan: int}  $context
     * @return array{0: string, 1: ?string} [tingkat, alasan]
     */
    public function adjustLevel(string $level, array $context): array
    {
        $reason = $this->applies($context);
        if ($reason === null) {
            return [$level, null];
        }
        $classes = $this->spec->classCodes('risiko');
        $k = array_search($this->rule()['kelas_dinolkan'], $classes, true);
        if ($level === $classes[$k]) {
            $level = $classes[min($k + 1, count($classes) - 1)];
        }

        return [$level, $reason];
    }
}
