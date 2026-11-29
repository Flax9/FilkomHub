<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Services\CalendarService;
use Illuminate\Http\Response;

class CalendarIcsController extends Controller
{
    public function __invoke(PortalEvent $event, CalendarService $calendar): Response
    {
        $ics = $calendar->buildIcs($event);

        return response($ics['content'], 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$ics['filename'].'"',
        ]);
    }
}
