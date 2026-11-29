<?php

namespace App\Modules\Advisor\Database\Seeders;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\AdvisorAccess;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\Curriculum;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\AcademicSyncService;
use Illuminate\Database\Seeder;

/**
 * Data contoh modul Advisor (DATA SINTETIS). Idempoten: aman dijalankan berulang.
 * Hanya menulis schema advisor; akun pengguna dibaca dari core.users.
 */
class AdvisorSeeder extends Seeder
{
    private const NIM_RANI = '225150200111001';

    public function run(AcademicSyncService $sync): void
    {
        foreach (config('advisor.curriculum_paths') as $path) {
            $this->seedCurriculum(require $path);
        }

        $this->seedRegulations();

        // Dosen PA lebih dulu, agar early warning saat sinkron juga sampai ke Dosen PA (ADV-AC-11.1).
        $this->seedAssignments();

        // Salin data akademik dummy untuk semua akun mahasiswa, lalu periksa early warning.
        $sync->syncAll();

        $this->seedPortfolio();
    }

    /** @param array{curriculum: array<string, mixed>, courses: list<array>} $catalog */
    private function seedCurriculum(array $catalog): void
    {
        $curriculum = Curriculum::query()->updateOrCreate(
            ['code' => $catalog['curriculum']['code']],
            $catalog['curriculum'],
        );

        foreach ($catalog['courses'] as [$code, $name, $credits, $semester, $type, $cluster, $prerequisites]) {
            Course::query()->updateOrCreate(
                ['curriculum_id' => $curriculum->id, 'code' => $code],
                [
                    'name' => $name,
                    'credits' => $credits,
                    'recommended_semester' => $semester,
                    'type' => $type,
                    'cluster' => $cluster,
                    'prerequisites' => $prerequisites,
                ],
            );
        }
    }

    private function seedRegulations(): void
    {
        $defaults = [
            // Batas SKS per semester menurut IP semester sebelumnya (usulan, perlu dikonfirmasi).
            RegulationParam::KEY_CREDIT_LIMITS => [
                ['min_ip' => 3.00, 'max_credits' => 24],
                ['min_ip' => 2.50, 'max_credits' => 21],
                ['min_ip' => 2.00, 'max_credits' => 18],
                ['min_ip' => 0.00, 'max_credits' => 15],
            ],
            RegulationParam::KEY_CREDITS_PER_SEMESTER => 18,
            // Ambang early warning dari ADV-F-12.
            'ambang_early_warning' => ['ip_semester_min' => 2.00, 'sks_tertinggal' => 12, 'sisa_semester' => 2],
        ];

        foreach ($defaults as $key => $value) {
            RegulationParam::query()->updateOrCreate(
                ['key' => $key, 'effective_from' => '2020-08-01'],
                ['value' => $value],
            );
        }
    }

    /** Semua mahasiswa demo dibimbing dosen pertama (Budi Santoso di UserSeeder). */
    private function seedAssignments(): void
    {
        $lecturer = User::query()->where('role', Role::DOSEN)->orderBy('id')->first();
        if ($lecturer === null) {
            return;
        }

        User::query()->whereIn('role', AdvisorAccess::MAHASISWA)->each(fn (User $student) => AdvisorAssignment::query()->updateOrCreate(
            ['student_id' => $student->id],
            ['lecturer_id' => $lecturer->id],
        ));
    }

    /** Portofolio contoh hanya untuk Rani (akun demo utama). */
    private function seedPortfolio(): void
    {
        User::query()->where('role', Role::MAHASISWA)->where('nim_nip', self::NIM_RANI)->each(function (User $student) {
            $profile = AcademicProfile::query()->where('student_id', $student->id)->first();
            if ($profile === null) {
                return;
            }

            $documents = [
                ['sertifikat', 'Sertifikat TensorFlow Developer', 'data_ai', 'internasional', 20, PortfolioDocument::STATUS_TERVERIFIKASI],
                ['prestasi', 'Juara 2 Lomba Data Science Nasional', 'data_ai', 'nasional', 30, PortfolioDocument::STATUS_TERVERIFIKASI],
                ['workshop_seminar', 'Workshop Pengembangan Web Laravel', 'pemrograman', 'lokal', 10, PortfolioDocument::STATUS_TERVERIFIKASI],
                ['organisasi', 'Pengurus Himpunan Mahasiswa Informatika', null, 'lokal', 10, PortfolioDocument::STATUS_MENUNGGU],
            ];

            foreach ($documents as [$category, $title, $cluster, $level, $points, $status]) {
                PortfolioDocument::query()->updateOrCreate(
                    ['profile_id' => $profile->id, 'title' => $title],
                    [
                        'category' => $category,
                        'cluster' => $cluster,
                        'level' => $level,
                        'skm_points' => $points,
                        'status' => $status,
                        'verified_at' => $status === PortfolioDocument::STATUS_TERVERIFIKASI ? now() : null,
                    ],
                );
            }
        });
    }
}
