<?php

namespace App\Modules\Advisor\Adapters;

use App\Core\Contracts\AcademicRecords;
use App\Core\Contracts\Data\AcademicProfile;
use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Exceptions\AcademicSystemUnavailable;

/**
 * Sistem akademik tiruan (PLT-AS-02). Membaca data sintetis dari berkas PHP di modul,
 * sehingga dapat diganti adapter API asli tanpa mengubah pemakai.
 */
class AkademikRecordsDummyAdapter implements AcademicRecords
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $students = null;

    /** @var array<string, array{0: string, 1: int}> kode MK => [nama, sks] */
    private array $courseIndex = [];

    public function profile(string $nim): ?AcademicProfile
    {
        $student = $this->student($nim);
        if ($student === null) {
            return null;
        }

        return new AcademicProfile(
            nim: $nim,
            prodi: $student['prodi'],
            angkatan: $student['angkatan'],
            curriculumCode: $student['curriculum'],
            currentSemester: $student['current_semester'],
        );
    }

    public function courseHistory(string $nim): array
    {
        $student = $this->student($nim);
        if ($student === null) {
            return [];
        }

        $index = $this->courses($student['curriculum']);

        return array_map(function (array $row) use ($index) {
            [$code, $semester, $grade] = $row;
            [$name, $credits] = $index[$code];

            return new CourseRecord($code, $name, $credits, $semester, $grade);
        }, $student['history']);
    }

    /** @return array<string, mixed>|null */
    private function student(string $nim): ?array
    {
        if (! config('advisor.akademik_available')) {
            throw new AcademicSystemUnavailable('Sistem akademik (dummy) sedang tidak tersedia.');
        }

        $this->students ??= require config('advisor.dummy_akademik_path');

        return $this->students[$nim] ?? null;
    }

    /** @return array<string, array{0: string, 1: int}> */
    private function courses(string $curriculumCode): array
    {
        if (! isset($this->courseIndex[$curriculumCode])) {
            $catalog = require config("advisor.curriculum_paths.{$curriculumCode}");
            foreach ($catalog['courses'] as [$code, $name, $credits]) {
                $this->courseIndex[$curriculumCode][$code] = [$name, $credits];
            }
        }

        return $this->courseIndex[$curriculumCode];
    }
}
