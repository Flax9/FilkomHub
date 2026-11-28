<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Salinan baca-saja profil akademik hasil sinkron (ADV-F-02). synced_at menunjukkan
 * kapan data terakhir diperbarui, ditampilkan bila sistem akademik tidak tersedia.
 */
class AcademicProfile extends Model
{
    protected $table = 'advisor.academic_profiles';

    protected $fillable = [
        'student_id', 'nim', 'prodi', 'angkatan', 'curriculum_id', 'current_semester', 'ipk', 'credits_passed', 'synced_at',
    ];

    protected function casts(): array
    {
        return ['ipk' => 'decimal:2', 'synced_at' => 'datetime'];
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function courseHistories(): HasMany
    {
        return $this->hasMany(CourseHistory::class, 'profile_id');
    }

    public function portfolioDocuments(): HasMany
    {
        return $this->hasMany(PortfolioDocument::class, 'profile_id');
    }
}
