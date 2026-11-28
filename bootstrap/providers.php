<?php

use App\Modules\Advisor\AdvisorServiceProvider;
use App\Modules\Facility\FacilityServiceProvider;
use App\Modules\Portal\PortalServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,

    // Modul FilkomHub. Urutan ini juga urutan grup menu di sidebar.
    PortalServiceProvider::class,
    FacilityServiceProvider::class,
    AdvisorServiceProvider::class,
];
