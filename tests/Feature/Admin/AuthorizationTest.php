<?php

use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Support\Facades\Route;

test('guests are redirected to login from the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('customers receive a forbidden response from the admin area', function () {
    $customer = User::factory()->active()->create();

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('active administrators can access the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('administrators are redirected to the admin dashboard after login', function () {
    $admin = User::factory()->admin()->create([
        'username' => 'admin-login',
        'password' => 'password123',
    ]);

    $this->post(route('login'), [
        'identity' => 'admin-login',
        'password' => 'password123',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('customers are redirected to the customer dashboard after login', function () {
    $customer = User::factory()->active()->create([
        'username' => 'customer-login',
        'password' => 'password123',
    ]);

    $this->post(route('login'), [
        'identity' => 'customer-login',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($customer);
});

test('administrators are redirected away from customer pages', function (string $routeName) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route($routeName))
        ->assertRedirect(route('admin.dashboard'));
})->with(['dashboard', 'wifi.settings', 'wifi.requests.history', 'account.show']);

test('customers still reach customer pages', function () {
    $customer = User::factory()->active()->create();

    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk();
});

test('every admin GET route requires authentication and the admin role', function () {
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();
    $mapping = RouterParameterMapping::factory()->create();
    $wifiRequest = WifiChangeRequest::factory()->recycle($customer, $router)->failed()->create();

    $urls = [
        route('admin.dashboard'),
        route('admin.customers.index'),
        route('admin.customers.create'),
        route('admin.customers.edit', $customer),
        route('admin.routers.index'),
        route('admin.routers.create'),
        route('admin.routers.edit', $router),
        route('admin.mappings.index'),
        route('admin.mappings.create'),
        route('admin.mappings.edit', $mapping),
        route('admin.requests.index'),
        route('admin.requests.show', $wifiRequest),
        route('admin.audit-logs.index'),
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    $this->actingAs($customer);

    foreach ($urls as $url) {
        $this->get($url)->assertForbidden();
    }
});

test('the documented admin route names exist', function () {
    $names = [
        'admin.dashboard',
        'admin.customers.index',
        'admin.customers.create',
        'admin.customers.edit',
        'admin.customers.update',
        'admin.customers.status',
        'admin.customers.password',
        'admin.routers.index',
        'admin.routers.create',
        'admin.routers.edit',
        'admin.routers.update',
        'admin.mappings.index',
        'admin.mappings.create',
        'admin.mappings.edit',
        'admin.mappings.update',
        'admin.mappings.toggle',
        'admin.requests.index',
        'admin.requests.show',
        'admin.requests.retry',
        'admin.audit-logs.index',
    ];

    foreach ($names as $name) {
        expect(Route::has($name))->toBeTrue();
    }
});
