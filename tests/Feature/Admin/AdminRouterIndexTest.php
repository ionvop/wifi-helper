<?php

use App\Models\Router;
use App\Models\User;

function routerSearchFixture(): array
{
    $targetCustomer = User::factory()->active()->create([
        'name' => 'Unique Customer',
        'username' => 'unique-customer',
        'isp_customer_id' => 'ISP-UNIQUE',
    ]);

    $target = Router::factory()->for($targetCustomer)->online()->create([
        'genieacs_device_id' => 'DEVICE-UNIQUE-1',
        'serial_number' => 'SERIAL-UNIQUE-1',
        'mac_address' => 'AA:BB:CC:DD:EE:FF',
        'manufacturer' => 'UniqueBrand',
        'model' => 'UniqueModel',
    ]);

    $otherCustomer = User::factory()->active()->create([
        'name' => 'Other Customer',
        'username' => 'other-customer',
        'isp_customer_id' => 'ISP-OTHER',
    ]);

    $other = Router::factory()->for($otherCustomer)->offline()->create([
        'genieacs_device_id' => 'DEVICE-OTHER-1',
        'serial_number' => 'SERIAL-OTHER-1',
        'mac_address' => '11:22:33:44:55:66',
        'manufacturer' => 'OtherBrand',
        'model' => 'OtherModel',
    ]);

    return [$target, $other];
}

test('administrators can search routers by every documented field', function (string $term) {
    $admin = User::factory()->admin()->create();
    routerSearchFixture();

    $this->actingAs($admin)
        ->get(route('admin.routers.index', ['q' => $term]))
        ->assertOk()
        ->assertSee('UniqueModel')
        ->assertDontSee('OtherModel');
})->with([
    'device id' => ['DEVICE-UNIQUE-1'],
    'serial' => ['SERIAL-UNIQUE-1'],
    'mac' => ['AA:BB:CC:DD:EE:FF'],
    'manufacturer' => ['UniqueBrand'],
    'model' => ['UniqueModel'],
    'customer name' => ['Unique Customer'],
    'customer username' => ['unique-customer'],
    'customer isp id' => ['ISP-UNIQUE'],
]);

test('routers can be filtered by management status', function () {
    $admin = User::factory()->admin()->create();
    routerSearchFixture();

    $this->actingAs($admin)
        ->get(route('admin.routers.index', ['status' => 'online']))
        ->assertOk()
        ->assertSee('UniqueModel')
        ->assertDontSee('OtherModel');
});

test('the router list shows the assigned customer', function () {
    $admin = User::factory()->admin()->create();
    routerSearchFixture();

    $this->actingAs($admin)
        ->get(route('admin.routers.index'))
        ->assertOk()
        ->assertSee('Unique Customer')
        ->assertSee('Other Customer');
});

test('customers cannot access router management', function () {
    $customer = User::factory()->active()->create();

    $this->actingAs($customer)
        ->get(route('admin.routers.index'))
        ->assertForbidden();
});
