<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Parameter regulasi berversi tanggal (ADV-F-13). Nilai disimpan sebagai JSON agar satu
 * tabel dapat memuat angka tunggal maupun tabel (mis. batas SKS per rentang IPK).
 */
class RegulationParam extends Model
{
    /** Batas SKS per semester menurut rentang IP semester sebelumnya: list<{min_ip, max_credits}>. */
    public const KEY_CREDIT_LIMITS = 'batas_sks_per_ip';

    /** Target SKS lulus per semester yang sudah ditempuh, untuk deteksi ketertinggalan. */
    public const KEY_CREDITS_PER_SEMESTER = 'target_sks_per_semester';

    /** Ambang early warning (ADV-F-12): {ip_semester_min, sks_tertinggal, sisa_semester}. */
    public const KEY_EARLY_WARNING = 'ambang_early_warning';

    protected $table = 'advisor.regulation_params';

    protected $fillable = ['key', 'value', 'effective_from', 'effective_until', 'created_by'];

    protected function casts(): array
    {
        return ['value' => 'array', 'effective_from' => 'date', 'effective_until' => 'date'];
    }
}
