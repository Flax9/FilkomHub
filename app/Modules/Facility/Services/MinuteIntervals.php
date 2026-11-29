<?php

namespace App\Modules\Facility\Services;

/**
 * Operasi himpunan untuk rentang menit dalam satu hari, mis. [[420, 600], [780, 900]] = 07.00–10.00 dan 13.00–15.00.
 * Dipakai laporan utilisasi agar pemakaian yang beririsan tidak terhitung dua kali.
 */
final class MinuteIntervals
{
    /**
     * Urutkan dan gabungkan rentang yang beririsan atau bersambung; buang rentang kosong.
     *
     * @param  list<array{0: int, 1: int}>  $intervals
     * @return list<array{0: int, 1: int}>
     */
    public static function normalize(array $intervals): array
    {
        $intervals = array_values(array_filter($intervals, fn (array $i) => $i[1] > $i[0]));
        usort($intervals, fn (array $a, array $b) => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($intervals as [$start, $end]) {
            $last = count($merged) - 1;
            if ($last >= 0 && $start <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $end);
            } else {
                $merged[] = [$start, $end];
            }
        }

        return $merged;
    }

    /** @param  list<array{0: int, 1: int}>  $intervals */
    public static function length(array $intervals): int
    {
        return array_sum(array_map(fn (array $i) => $i[1] - $i[0], self::normalize($intervals)));
    }

    /**
     * @param  list<array{0: int, 1: int}>  $a
     * @param  list<array{0: int, 1: int}>  $b
     * @return list<array{0: int, 1: int}>
     */
    public static function intersect(array $a, array $b): array
    {
        $result = [];
        foreach (self::normalize($a) as [$aStart, $aEnd]) {
            foreach (self::normalize($b) as [$bStart, $bEnd]) {
                $start = max($aStart, $bStart);
                $end = min($aEnd, $bEnd);
                if ($end > $start) {
                    $result[] = [$start, $end];
                }
            }
        }

        return self::normalize($result);
    }

    /**
     * Rentang $a dikurangi rentang $b.
     *
     * @param  list<array{0: int, 1: int}>  $a
     * @param  list<array{0: int, 1: int}>  $b
     * @return list<array{0: int, 1: int}>
     */
    public static function subtract(array $a, array $b): array
    {
        $result = self::normalize($a);
        foreach (self::normalize($b) as [$bStart, $bEnd]) {
            $next = [];
            foreach ($result as [$start, $end]) {
                if ($bEnd <= $start || $bStart >= $end) {
                    $next[] = [$start, $end];

                    continue;
                }
                if ($bStart > $start) {
                    $next[] = [$start, $bStart];
                }
                if ($bEnd < $end) {
                    $next[] = [$bEnd, $end];
                }
            }
            $result = $next;
        }

        return self::normalize($result);
    }
}
