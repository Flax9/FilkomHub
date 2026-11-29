<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Penilaian mahasiswa atas rekomendasi jalur (ADV-AC-03.5, DEF-ADV-024). Satu baris per
 * (profil, semester, jalur); penilaian boleh diubah dan setiap perubahan tercatat di audit.
 */
class RecommendationFeedback extends Model
{
    public const VALUES = ['membantu' => 'Membantu', 'tidak_membantu' => 'Tidak membantu'];

    protected $table = 'advisor.recommendation_feedback';

    protected $fillable = ['profile_id', 'student_id', 'semester', 'path', 'source', 'model_version', 'value', 'rated_at'];

    protected function casts(): array
    {
        return ['rated_at' => 'datetime'];
    }

    public function label(): string
    {
        return self::VALUES[$this->value] ?? $this->value;
    }
}
