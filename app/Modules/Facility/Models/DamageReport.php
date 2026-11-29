<?php

namespace App\Modules\Facility\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan kerusakan fasilitas (FAC-F-13). Alur status: Baru -> Diproses -> Selesai, lalu ditutup
 * (closed_at) agar keluar dari daftar aktif; riwayat tetap tersimpan (FAC-AC-08.4).
 *
 * @property int $id
 * @property int $room_id
 * @property int $reporter_user_id
 * @property string $description
 * @property string|null $photo_path
 * @property string $status
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable $created_at
 * @property-read Room $room
 */
class DamageReport extends Model
{
    public const STATUS_BARU = 'Baru';

    public const STATUS_DIPROSES = 'Diproses';

    public const STATUS_SELESAI = 'Selesai';

    /** Status berikutnya yang boleh dipilih petugas dari status sekarang. */
    public const NEXT = [
        self::STATUS_BARU => [self::STATUS_DIPROSES, self::STATUS_SELESAI],
        self::STATUS_DIPROSES => [self::STATUS_SELESAI],
        self::STATUS_SELESAI => [],
    ];

    protected $table = 'facility.damage_reports';

    protected $fillable = ['room_id', 'reporter_user_id', 'description', 'photo_path', 'status', 'closed_at'];

    protected function casts(): array
    {
        return [
            'closed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(DamageReportHistory::class)->orderBy('id');
    }

    /** Nomor laporan yang dibaca orang, mis. DR-0007. */
    public function code(): string
    {
        return sprintf('DR-%04d', $this->id);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /** Nada badge sesuai prototipe (STATUS_TONE.damage). */
    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_BARU => 'info',
            self::STATUS_DIPROSES => 'warn',
            default => 'ok',
        };
    }
}
