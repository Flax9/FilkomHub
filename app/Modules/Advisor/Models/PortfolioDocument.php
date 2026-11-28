<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dokumen portofolio mahasiswa. Hanya yang Terverifikasi dipakai dasbor dan rekomendasi (ADV-F-08).
 */
class PortfolioDocument extends Model
{
    public const STATUS_MENUNGGU = 'Menunggu';

    public const STATUS_TERVERIFIKASI = 'Terverifikasi';

    public const STATUS_DITOLAK = 'Ditolak';

    public const CATEGORIES = ['sertifikat', 'prestasi', 'workshop_seminar', 'organisasi'];

    protected $table = 'advisor.portfolio_documents';

    protected $fillable = [
        'profile_id', 'category', 'title', 'cluster', 'level', 'skm_points', 'file_path',
        'status', 'rejection_reason', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AcademicProfile::class, 'profile_id');
    }

    public function scopeVerified(Builder $query): void
    {
        $query->where('status', self::STATUS_TERVERIFIKASI);
    }
}
