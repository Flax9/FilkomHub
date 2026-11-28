<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;

/**
 * Aturan penggunaan ruang saat pengajuan (FAC-F-08; FAC-AC-14.1, 14.2): waktu tidak lewat,
 * jam operasional, durasi maksimum, batas pengajuan H-n, dan kapasitas.
 *
 * Murni (tanpa database): membaca $room->rule yang sudah dimuat. Bentrok jadwal diperiksa
 * terpisah oleh ConflictDetector.
 */
class BookingRuleChecker
{
    public function check(Room $room, TimeSlot $slot, ?int $participants, CarbonImmutable $now, ?RuleCheck $result = null): RuleCheck
    {
        $result ??= new RuleCheck;
        $today = $now->startOfDay();

        if ($slot->date->lessThan($today)) {
            $result->fail('date', 'Tanggal sudah lewat. Pilih hari ini atau tanggal berikutnya.');
        } elseif ($slot->date->equalTo($today) && $slot->startMinutes < $now->hour * 60 + $now->minute) {
            $result->fail('start', 'Waktu mulai sudah lewat. Pilih jam yang belum lewat.');
        }

        if ($rule = $room->rule) {
            $opens = $rule->opensAtMinutes();
            $closes = $rule->closesAtMinutes();
            $hours = TimeSlot::format($opens).'–'.TimeSlot::format($closes);
            $inHours = $slot->startMinutes >= $opens && $slot->endMinutes <= $closes;
            $result->rule("Jam operasional {$hours}", $inHours);
            if (! $inHours) {
                $result->fail('start', "Di luar jam operasional ruang ini ({$hours}).");
            }

            $max = $rule->max_duration_minutes;
            $withinDuration = $slot->durationMinutes() <= $max;
            $result->rule('Durasi maksimum '.self::duration($max), $withinDuration);
            if (! $withinDuration) {
                $result->fail('end', 'Durasi '.self::duration($slot->durationMinutes()).' melebihi batas ruang ini (maksimum '.self::duration($max).').');
            }

            $leadDays = $rule->lead_days;
            $daysAhead = (int) $today->diffInDays($slot->date, false);
            $inTime = $daysAhead >= $leadDays;
            $result->rule($leadDays > 0 ? "Diajukan paling lambat H-{$leadDays}" : 'Boleh diajukan di hari yang sama', $inTime);
            if (! $inTime && $daysAhead >= 0) {
                $deadline = $slot->date->subDays($leadDays)->locale('id')->translatedFormat('l, j M Y');
                $result->fail('date', "Ruang ini harus diajukan paling lambat H-{$leadDays}, yaitu {$deadline}. Pilih tanggal lain atau ruang lain.");
            }
        }

        if ($participants !== null && $participants > 0) {
            $fits = $participants <= $room->capacity;
            $result->rule("Kapasitas {$room->capacity} orang", $fits);
            if (! $fits) {
                $result->fail('participants', "Melebihi kapasitas ruang ({$room->capacity} orang). Kurangi peserta atau pilih ruang lain.");
            }
        }

        return $result;
    }

    /** 240 -> "4 jam", 150 -> "2 jam 30 menit" */
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? "{$hours} jam" : '').($rest ? " {$rest} menit" : ''));
    }
}
