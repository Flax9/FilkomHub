<?php

use App\Modules\Auth\Presentation\Http\Controllers\DummySsoController;
use App\Modules\Auth\Presentation\Http\Controllers\HomeController;
use App\Modules\Auth\Presentation\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'show'])->name('login');
    Route::post('/masuk/sso', [LoginController::class, 'redirect'])->name('auth.sso.redirect');
    Route::get('/sso-dummy', DummySsoController::class)->name('auth.sso.dummy');
    Route::get('/masuk/sso/callback', [LoginController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('auth.sso.callback');
});

Route::post('/keluar', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
