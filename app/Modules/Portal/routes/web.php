<?php

use App\Core\Models\Role;
use App\Modules\Portal\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

// Prefix /portal, nama route portal.*, middleware web + auth (lihat PortalServiceProvider).

Route::get('/', Dashboard::class)
    ->middleware('role:'.implode(',', Role::ALL))
    ->name('dashboard');
