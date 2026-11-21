<?php

namespace App\Modules\Notifikasi\Providers;

use App\Modules\Notifikasi\Contracts\DeliveryContract;
use App\Modules\Notifikasi\Infrastructure\EmailDeliveryService;
use App\Shared\Module\ModuleServiceProvider;

final class NotifikasiModuleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Notifikasi';
    }

    public function register(): void
    {
        $this->app->bind(DeliveryContract::class, EmailDeliveryService::class);
    }
}
