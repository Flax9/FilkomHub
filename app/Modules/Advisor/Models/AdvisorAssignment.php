<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Penugasan Dosen PA. Dosen PA adalah pengguna berperan dosen yang memiliki mahasiswa
 * bimbingan di tabel ini; ia hanya boleh melihat mahasiswa bimbingannya (ADV-F-01).
 */
class AdvisorAssignment extends Model
{
    protected $table = 'advisor.advisor_assignments';

    protected $fillable = ['student_id', 'lecturer_id'];
}
