<?php

namespace App\Modules\Portal\Contracts;

/** Label sumber di pusat notifikasi terpadu (POR-F-13). */
enum NotificationSource: string
{
    case Portal = 'Portal';
    case Facility = 'Facility';
    case Advisor = 'Advisor';
}
