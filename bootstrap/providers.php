<?php

use App\Modules\Advisor\Providers\AdvisorModuleServiceProvider;
use App\Modules\Auth\Providers\AuthModuleServiceProvider;
use App\Modules\Facility\Providers\FacilityModuleServiceProvider;
use App\Modules\Notifikasi\Providers\NotifikasiModuleServiceProvider;
use App\Modules\Portal\Providers\PortalModuleServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,

    // Modul FilkomHub (Bagian D). Urutan: Auth dan Notifikasi sebagai modul bersama,
    // lalu tiga subsistem.
    AuthModuleServiceProvider::class,
    NotifikasiModuleServiceProvider::class,
    PortalModuleServiceProvider::class,
    FacilityModuleServiceProvider::class,
    AdvisorModuleServiceProvider::class,
];
