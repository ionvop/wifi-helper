<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\RequestStatusController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\WifiController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/manifest.json', function () {
    $contents = file_get_contents(public_path('manifest.json'));

    abort_if($contents === false, 404);

    return response($contents, 200, ['Content-Type' => 'application/json']);
})->name('pwa.manifest');

Route::get('/service-worker.js', function () {
    $contents = file_get_contents(public_path('service-worker.js'));

    abort_if($contents === false, 404);

    return response($contents, 200, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.service-worker');

Route::view('/offline.html', 'offline')->name('pwa.offline');

Route::get('/icons/{icon}', function (string $icon) {
    $matches = preg_match('/^icon-(?:192|512)\.png$/', $icon);

    abort_if($matches !== 1, 404);

    return response()->file(public_path('icons/'.$icon));
})->where('icon', 'icon-(?:192|512)\.png')->name('pwa.icon');

Route::controller(AuthController::class)->group(function (): void {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->middleware('throttle:login');
    Route::post('/logout', 'destroy')->name('logout');
});

Route::middleware(['auth', EnsureActiveAccount::class])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/routers/{router}', [RouterController::class, 'show'])->name('router.show');

    Route::get('/wifi/settings', [WifiController::class, 'create'])->name('wifi.settings');
    Route::post('/wifi/settings', [WifiController::class, 'store'])->name('wifi.settings.store');
    Route::get('/wifi/requests/{wifiChangeRequest?}', [RequestStatusController::class, 'show'])->name('wifi.requests.status');
    Route::get('/wifi/history', [HistoryController::class, 'index'])->name('wifi.requests.history');
    Route::view('/account', 'account.show')->name('account.show');
    Route::view('/pwa/install', 'pwa.install')->name('pwa.install');
});
