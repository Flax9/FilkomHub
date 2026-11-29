<?php

use App\Core\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
| Route Core: login SSO dan pengalihan ke halaman awal.
| Route modul didaftarkan oleh ServiceProvider masing-masing (/portal, /facility, /advisor).
*/

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/sso/redirect', [AuthController::class, 'redirectToSso'])->name('sso.redirect');
    Route::get('/sso/dummy', [AuthController::class, 'dummyPicker'])->name('sso.dummy');
    Route::post('/sso/callback', [AuthController::class, 'callback'])->name('sso.callback');
    Route::post('/sso/simulasi-down', [AuthController::class, 'toggleSsoSimulation'])->name('sso.simulate-down'); // dummy saja
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
