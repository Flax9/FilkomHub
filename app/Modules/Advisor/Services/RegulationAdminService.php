<?php

namespace App\Modules\Advisor\Services;

use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\RegulationParam;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Pengelolaan parameter regulasi oleh Staf Akademik (ADV-F-13, ADV-UC-10).
 * Perubahan selalu berupa versi baru bertanggal berlaku; versi lama tidak ditimpa,
 * sehingga aturan lama tetap dipakai sampai tanggal berlaku aturan baru (ADV-AC-07.2).
 */
class RegulationAdminService
{
    public const MANAGED_KEYS = [
        RegulationParam::KEY_CREDIT_LIMITS => 'Batas SKS per IP semester sebelumnya',
        RegulationParam::KEY_CREDITS_PER_SEMESTER => 'Target SKS lulus per semester',
        'ambang_early_warning' => 'Ambang early warning',
    ];

    public function __construct(private readonly RegulationService $regulations) {}

    public function addVersion(string $key, mixed $value, CarbonImmutable $effectiveFrom, int $actorId): RegulationParam
    {
        $current = $this->regulations->value($key, $effectiveFrom);

        $param = RegulationParam::query()->updateOrCreate(
            ['key' => $key, 'effective_from' => $effectiveFrom->toDateString()],
            ['value' => $value, 'created_by' => $actorId],
        );

        // Audit memuat nilai lama dan baru (ADV-AC-07.3, ADV-NF-06).
        AuditLog::record($actorId, 'regulasi.diubah', 'regulation_param', $param->id,
            ['key' => $key, 'value' => $current],
            ['key' => $key, 'value' => $value, 'berlaku_mulai' => $effectiveFrom->toDateString()],
        );

        return $param;
    }

    /** Teks yang mudah dibaca untuk satu nilai parameter. */
    public static function describe(string $key, mixed $value): string
    {
        $ip = fn ($n) => number_format((float) $n, 2, ',', '.');

        return match ($key) {
            RegulationParam::KEY_CREDIT_LIMITS => collect($value)
                ->map(fn ($r) => "IP ≥ {$ip($r['min_ip'])}: {$r['max_credits']} SKS")->implode(' · '),
            RegulationParam::KEY_CREDITS_PER_SEMESTER => "{$value} SKS per semester",
            'ambang_early_warning' => "IP semester < {$ip($value['ip_semester_min'])} · tertinggal ≥ {$value['sks_tertinggal']} SKS · sisa ≤ {$value['sisa_semester']} semester",
            default => json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * Riwayat versi per kunci, dengan status Berlaku / Terjadwal / Lampau.
     *
     * @return Collection<int, array{param: RegulationParam, status: string}>
     */
    public function history(string $key): Collection
    {
        $today = now()->toDateString();
        $versions = RegulationParam::query()->where('key', $key)->orderByDesc('effective_from')->get();
        $activeId = $versions->first(fn (RegulationParam $p) => $p->effective_from->toDateString() <= $today
            && ($p->effective_until === null || $p->effective_until->toDateString() >= $today))?->id;

        return $versions->map(fn (RegulationParam $p) => [
            'param' => $p,
            'status' => match (true) {
                $p->id === $activeId => 'Berlaku',
                $p->effective_from->toDateString() > $today => 'Terjadwal',
                default => 'Lampau',
            },
        ]);
    }
}
