<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\AcademicSystem;
use App\Modules\Facility\Models\ClassSchedule;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin jadwal kuliah semester berjalan dari Sistem Akademik ke facility.class_schedules
 * (FAC-F-05, FAC-UC-06). Dijadwalkan tiap jam; ruang terblokir otomatis pada jam kuliah.
 */
class ClassScheduleSync
{
    public function __construct(private readonly AcademicSystem $academic) {}

    /** @return int jumlah slot jadwal yang tersimpan */
    public function sync(?CarbonImmutable $reference = null): int
    {
        $reference = ($reference ?? CarbonImmutable::now())->startOfWeek(); // Senin minggu ini
        $roomIds = Room::query()->pluck('id', 'code');
        $syncedAt = CarbonImmutable::now();
        $semester = $this->semesterOf($reference);
        $rows = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $reference->addDays($offset);

            foreach ($this->academic->classSchedules($date) as $schedule) {
                $roomId = $roomIds[$schedule->roomCode] ?? null;
                if ($roomId === null) {
                    continue; // ruang tidak dikelola FAC
                }

                $rows[] = [
                    'room_id' => $roomId,
                    'weekday' => $date->isoWeekday(),
                    'starts_at' => $schedule->startsAt,
                    'ends_at' => $schedule->endsAt,
                    'course_code' => $schedule->courseCode,
                    'course_name' => $schedule->courseName,
                    'class_name' => $schedule->className,
                    'semester' => $semester,
                    'synced_at' => $syncedAt,
                ];
            }
        }

        DB::transaction(function () use ($rows) {
            ClassSchedule::query()->delete();
            ClassSchedule::query()->insert($rows);
        });

        return count($rows);
    }

    /** Agustus–Januari = Ganjil, Februari–Juli = Genap. */
    private function semesterOf(CarbonImmutable $date): string
    {
        $startYear = $date->month >= 8 ? $date->year : $date->year - 1;
        $term = ($date->month >= 8 || $date->month === 1) ? 'Ganjil' : 'Genap';

        return "{$startYear}/".($startYear + 1)." {$term}";
    }
}
