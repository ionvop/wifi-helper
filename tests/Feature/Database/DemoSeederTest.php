<?php

use App\Enums\UserRole;
use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\MockGenieAcsClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('the demo seeder creates the expected domain data', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect($user->isp_customer_id)->toBe('ISP-00001');
    expect($user->username)->toBe('demo-customer');
    expect($user->role)->toBe(UserRole::Customer);
    expect(Hash::check('password', $user->password))->toBeTrue();
    expect(Router::query()->whereBelongsTo($user)->count())->toBe(1);
    expect(RouterParameterMapping::query()->where('manufacturer', 'DemoRouter')->exists())->toBeTrue();
    expect(WifiChangeRequest::query()->whereBelongsTo($user)->count())->toBe(3);
});

test('the application resolves the mock GenieACS driver by default', function () {
    expect(config('genieacs.driver'))->toBe('mock');
    expect(app(GenieAcsClient::class))->toBeInstanceOf(MockGenieAcsClient::class);
});

test('the demo seeder refuses to run in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0)
        ->and(Router::count())->toBe(0)
        ->and(RouterParameterMapping::count())->toBe(0)
        ->and(WifiChangeRequest::count())->toBe(0);
});
