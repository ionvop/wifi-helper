<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RouterController;
use App\Http\Controllers\Admin\RouterParameterMappingController;
use App\Http\Controllers\Admin\WifiRequestController;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administrator Routes
|--------------------------------------------------------------------------
|
| These routes are registered by routes/web.php under the "admin" prefix
| and name, protected by auth, EnsureActiveAccount, and EnsureAdmin.
|
*/

Route::bind('user', fn (string $value): User => User::customers()->findOrFail($value));

Route::bind('wifiChangeRequest', fn (string $value): WifiChangeRequest => WifiChangeRequest::query()
    ->select(WifiChangeRequest::adminColumns())
    ->whereKey($value)
    ->firstOrFail());

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
Route::get('/customers/{user}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
Route::patch('/customers/{user}', [CustomerController::class, 'update'])->name('customers.update');
Route::patch('/customers/{user}/status', [CustomerController::class, 'updateStatus'])->name('customers.status');
Route::patch('/customers/{user}/password', [CustomerController::class, 'resetPassword'])->name('customers.password');

Route::get('/routers', [RouterController::class, 'index'])->name('routers.index');
Route::get('/routers/create', [RouterController::class, 'create'])->name('routers.create');
Route::post('/routers', [RouterController::class, 'store'])->name('routers.store');
Route::get('/routers/{router}/edit', [RouterController::class, 'edit'])->name('routers.edit');
Route::patch('/routers/{router}', [RouterController::class, 'update'])->name('routers.update');

Route::get('/parameter-mappings', [RouterParameterMappingController::class, 'index'])->name('mappings.index');
Route::get('/parameter-mappings/create', [RouterParameterMappingController::class, 'create'])->name('mappings.create');
Route::post('/parameter-mappings', [RouterParameterMappingController::class, 'store'])->name('mappings.store');
Route::get('/parameter-mappings/{mapping}/edit', [RouterParameterMappingController::class, 'edit'])->name('mappings.edit');
Route::patch('/parameter-mappings/{mapping}', [RouterParameterMappingController::class, 'update'])->name('mappings.update');
Route::patch('/parameter-mappings/{mapping}/toggle', [RouterParameterMappingController::class, 'toggle'])->name('mappings.toggle');

Route::get('/requests', [WifiRequestController::class, 'index'])->name('requests.index');
Route::get('/requests/{wifiChangeRequest}', [WifiRequestController::class, 'show'])->name('requests.show');
Route::post('/requests/{wifiChangeRequest}/retry', [WifiRequestController::class, 'retry'])->name('requests.retry');

Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
