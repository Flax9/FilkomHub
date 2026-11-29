<?php

namespace App\Core\Contracts;

use App\Core\Contracts\Data\UpcomingEvent;
use Carbon\CarbonImmutable;

/**
 * Kegiatan publik terdekat dari kalender kampus, untuk panel halaman masuk.
 *
 * Implementasi direncanakan di modul Portal (kalender kegiatan, POR). Selama belum ada
 * binding, halaman masuk menampilkan "Belum ada kegiatan terjadwal".
 */
interface UpcomingEventProvider
{
    public function next(CarbonImmutable $from): ?UpcomingEvent;
}
