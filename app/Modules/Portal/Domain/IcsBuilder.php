<?php

namespace App\Modules\Portal\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Generator berkas iCalendar (.ics) sesuai RFC 5545 (POR-F-11, POR-AC-05.1).
 */
final class IcsBuilder
{
    public function buildEvent(
        string $uid,
        string $title,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        bool $isAllDay = false,
        ?string $location = null,
        ?string $description = null,
        string $status = 'Aktif',
        ?CarbonInterface $dtStamp = null,
    ): string {
        $stamp = ($dtStamp ?? CarbonImmutable::now('UTC'))->utc()->format('Ymd\THis\Z');
        $eventStatus = $status === 'Dibatalkan' ? 'CANCELLED' : 'CONFIRMED';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//FilkomHub FILKOM UB//Portal Calendar//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$this->escapeText($uid),
            'DTSTAMP:'.$stamp,
        ];

        if ($isAllDay) {
            $startDate = $startsAt->format('Ymd');
            $endDate = $endsAt->format('Y-m-d') === $startsAt->format('Y-m-d')
                ? $endsAt->toImmutable()->addDay()->format('Ymd')
                : $endsAt->toImmutable()->addDay()->format('Ymd');

            $lines[] = 'DTSTART;VALUE=DATE:'.$startDate;
            $lines[] = 'DTEND;VALUE=DATE:'.$endDate;
        } else {
            $lines[] = 'DTSTART:'.$startsAt->toImmutable()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$endsAt->toImmutable()->utc()->format('Ymd\THis\Z');
        }

        $lines[] = 'SUMMARY:'.$this->escapeText($title);

        if ($location !== null && trim($location) !== '') {
            $lines[] = 'LOCATION:'.$this->escapeText(trim($location));
        }

        if ($description !== null && trim($description) !== '') {
            $lines[] = 'DESCRIPTION:'.$this->escapeText(trim($description));
        }

        $lines[] = 'STATUS:'.$eventStatus;
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    public function filenameFor(string $title): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));

        return ($slug !== '' ? $slug : 'kegiatan-filkom').'.ics';
    }

    private function escapeText(string $value): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $value);

        return str_replace(
            ['\\', ';', ',', "\n"],
            ['\\\\', '\\;', '\\,', '\\n'],
            $normalized,
        );
    }
}
