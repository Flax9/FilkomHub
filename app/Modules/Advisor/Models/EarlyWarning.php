<?php

namespace App\Modules\Advisor\Models;

use App\Modules\Advisor\Services\Domain\EarlyWarningRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Early warning akademik (ADV-F-12). Status: Aktif -> Selesai bila kondisinya hilang pada
 * sinkron berikutnya (ADV-AC-11.3). Satu baris per (profil, jenis, semester).
 */
class EarlyWarning extends Model
{
    public const STATUS_AKTIF = 'Aktif';

    public const STATUS_SELESAI = 'Selesai';

    public const LABELS = [
        EarlyWarningRules::IP_RENDAH => 'IP semester rendah',
        EarlyWarningRules::SKS_TERTINGGAL => 'SKS tertinggal dari rencana kurikulum',
        EarlyWarningRules::MASA_STUDI => 'Sisa masa studi hampir habis',
    ];

    protected $table = 'advisor.early_warnings';

    protected $fillable = ['profile_id', 'student_id', 'type', 'semester', 'status', 'details', 'detected_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['details' => 'array', 'detected_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AcademicProfile::class, 'profile_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }

    /** Data dasar dalam satu kalimat (ADV-AC-11.4), dipakai banner dan notifikasi. */
    public function basis(): string
    {
        return self::describe($this->type, $this->details ?? []);
    }

    /** @param array<string, mixed> $d */
    public static function describe(string $type, array $d): string
    {
        $num = fn ($n) => number_format((float) $n, 2, ',', '.');

        return match ($type) {
            EarlyWarningRules::IP_RENDAH => "IP semester {$d['semester']} {$num($d['ip'])}, di bawah ambang {$num($d['ambang'])}.",
            EarlyWarningRules::SKS_TERTINGGAL => "{$d['sks_lulus']} dari target {$d['target']} SKS setelah {$d['semester_selesai']} semester "
                ."({$d['target_per_semester']} SKS/semester), tertinggal {$d['tertinggal']} SKS; ambang ≥ {$d['ambang']} SKS.",
            EarlyWarningRules::MASA_STUDI => "Semester {$d['semester_berjalan']} dari maksimal {$d['maks_semester']}, sisa {$d['sisa']} semester "
                ."(ambang ≤ {$d['ambang']}); SKS lulus {$d['sks_lulus']} dari {$d['sks_minimal']}.",
            default => '',
        };
    }
}
