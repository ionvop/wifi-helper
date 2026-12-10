<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RouterController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::controller(AuthController::class)->group(function (): void {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->middleware('throttle:login');
    Route::post('/logout', 'destroy')->name('logout');
});

Route::middleware(['auth', EnsureActiveAccount::class])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/routers/{router}', [RouterController::class, 'show'])->name('router.show');

    Route::view('/wifi/settings', 'wifi.settings')->name('wifi.settings');
    Route::view('/wifi/requests', 'wifi.status')->name('wifi.requests.status');
    Route::view('/wifi/history', 'wifi.history')->name('wifi.requests.history');
    Route::view('/account', 'account.show')->name('account.show');
    Route::view('/pwa/install', 'pwa.install')->name('pwa.install');
});
