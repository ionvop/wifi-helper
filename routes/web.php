<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\RequestStatusController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\WifiController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCustomer;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::controller(AuthController::class)->group(function (): void {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->middleware('throttle:login');
    Route::post('/logout', 'destroy')->name('logout');
});

Route::middleware(['auth', EnsureActiveAccount::class, EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

Route::middleware(['auth', EnsureActiveAccount::class, EnsureCustomer::class])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/routers/{router}', [RouterController::class, 'show'])->name('router.show');

    Route::get('/wifi/settings', [WifiController::class, 'create'])->name('wifi.settings');
    Route::post('/wifi/settings', [WifiController::class, 'store'])
        ->middleware('throttle:wifi-settings')
        ->name('wifi.settings.store');
    Route::get('/wifi/requests/{wifiChangeRequest?}', [RequestStatusController::class, 'show'])->name('wifi.requests.status');
    Route::get('/wifi/history', [HistoryController::class, 'index'])->name('wifi.requests.history');
    Route::view('/account', 'account.show')->name('account.show');
    Route::view('/pwa/install', 'pwa.install')->name('pwa.install');
});
