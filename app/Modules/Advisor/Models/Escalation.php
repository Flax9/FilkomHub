<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kasus eskalasi (ADV-F-07). Riwayat kasus = baris ini + audit log `eskalasi.*` (ADV-AC-10.4).
 *
 * @property int $id
 * @property int $student_id
 * @property ?int $lecturer_id
 * @property string $type
 * @property ?string $category
 * @property string $topic
 * @property string $summary
 * @property array<string, mixed> $data_snapshot
 * @property string $status
 * @property ?string $response
 */
class Escalation extends Model
{
    public const TYPE_DOSEN_PA = 'dosen_pa';

    public const TYPE_HELPDESK = 'helpdesk';

    public const TYPES = [
        self::TYPE_DOSEN_PA => 'Dosen PA (isu akademik strategis)',
        self::TYPE_HELPDESK => 'Helpdesk (pengecualian administratif)',
    ];

    public const STATUS_DIAJUKAN = 'Diajukan';

    public const STATUS_DIJAWAB = 'Dijawab';

    public const STATUS_DITERUSKAN = 'Diteruskan ke helpdesk';

    protected $table = 'advisor.escalations';

    protected $fillable = [
        'student_id', 'profile_id', 'lecturer_id', 'type', 'category', 'topic', 'summary', 'data_snapshot',
        'status', 'consented_at', 'response', 'responded_by', 'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'data_snapshot' => 'array',
            'consented_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    /** Nomor kasus yang ditampilkan ke pengguna dan ikut di tiket POR. */
    public function reference(): string
    {
        return sprintf('ESK-%05d', $this->id);
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_DOSEN_PA ? 'Dosen PA' : 'Helpdesk';
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_DIJAWAB => 'ok',
            self::STATUS_DITERUSKAN => 'info',
            default => 'warn',
        };
    }
}
