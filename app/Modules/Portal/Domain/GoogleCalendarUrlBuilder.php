<?php

namespace App\Modules\Portal\Domain;

use Carbon\CarbonInterface;

/**
 * Pembentuk tautan tambah kegiatan langsung ke Google Calendar (action=TEMPLATE).
 */
final class GoogleCalendarUrlBuilder
{
    private const BASE_URL = 'https://calendar.google.com/calendar/render';

    public function build(
        string $title,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        bool $isAllDay = false,
        ?string $location = null,
        ?string $description = null,
    ): string {
        if ($isAllDay) {
            $startStr = $startsAt->format('Ymd');
            $endStr = $endsAt->toImmutable()->addDay()->format('Ymd');
        } else {
            $startStr = $startsAt->toImmutable()->utc()->format('Ymd\THis\Z');
            $endStr = $endsAt->toImmutable()->utc()->format('Ymd\THis\Z');
        }

        $params = [
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => "{$startStr}/{$endStr}",
        ];

        if ($location !== null && trim($location) !== '') {
            $params['location'] = trim($location);
        }

        if ($description !== null && trim($description) !== '') {
            $params['details'] = trim($description);
        }

        return self::BASE_URL.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
