<?php

use App\Enums\RouterStatus;
use App\Models\AdminAuditLog;
use App\Models\Router;
use App\Models\User;

function routerPayload(User $customer, array $overrides = []): array
{
    return [
        'user_id' => $customer->id,
        'genieacs_device_id' => 'device-new-1',
        'serial_number' => 'serial-new-1',
        'mac_address' => '00:11:22:33:44:55',
        'manufacturer' => 'Brand',
        'model' => 'Model',
        'firmware_version' => '1.0.0',
        'status' => RouterStatus::Online->value,
        ...$overrides,
    ];
}

test('an administrator can create a router for a customer', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();

    $this->actingAs($admin)
        ->post(route('admin.routers.store'), routerPayload($customer))
        ->assertRedirect();

    $router = Router::query()->where('genieacs_device_id', 'device-new-1')->firstOrFail();

    expect($router->user_id)->toBe($customer->id)
        ->and($router->status)->toBe(RouterStatus::Online);

    $log = AdminAuditLog::query()->where('action', 'router.created')->firstOrFail();

    expect($log->auditable_id)->toBe($router->id)
        ->and($log->changes['genieacs_device_id'])->toBe('device-new-1');
});

test('an administrator can update router metadata', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create([
        'model' => 'Old-Model',
        'status' => RouterStatus::Unknown,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.routers.update', $router), routerPayload($customer, [
            'model' => 'New-Model',
            'firmware_version' => '2.0.0',
            'status' => RouterStatus::Offline->value,
        ]))
        ->assertRedirect(route('admin.routers.edit', $router));

    $fresh = $router->refresh();

    expect($fresh->model)->toBe('New-Model')
        ->and($fresh->firmware_version)->toBe('2.0.0')
        ->and($fresh->status)->toBe(RouterStatus::Offline);

    $log = AdminAuditLog::query()->where('action', 'router.updated')->firstOrFail();

    expect($log->changes['model'])->toBe(['from' => 'Old-Model', 'to' => 'New-Model'])
        ->and($log->changes['status'])->toBe([
            'from' => RouterStatus::Unknown->value,
            'to' => RouterStatus::Offline->value,
        ]);
});

test('router reassignment is audited distinctly', function () {
    $admin = User::factory()->admin()->create();
    $original = User::factory()->active()->create();
    $replacement = User::factory()->active()->create();
    $router = Router::factory()->for($original)->create();

    $this->actingAs($admin)
        ->patch(route('admin.routers.update', $router), routerPayload($replacement))
        ->assertRedirect(route('admin.routers.edit', $router));

    expect($router->refresh()->user_id)->toBe($replacement->id);

    $log = AdminAuditLog::query()->where('action', 'router.reassigned')->firstOrFail();

    expect($log->changes['user_id'])->toBe([
        'from' => $original->id,
        'to' => $replacement->id,
    ]);
});

test('the router create and edit forms render', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create(['genieacs_device_id' => 'render-device-1']);

    $this->actingAs($admin)
        ->get(route('admin.routers.create'))
        ->assertOk()
        ->assertSee('Assign router');

    $this->actingAs($admin)
        ->get(route('admin.routers.edit', $router))
        ->assertOk()
        ->assertSee('Edit router')
        ->assertSee('render-device-1');
});

test('router validation rejects invalid owners, macs, device ids, and statuses', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.routers.create'))
        ->post(route('admin.routers.store'), routerPayload($customer, [
            'user_id' => $otherAdmin->id,
        ]))
        ->assertRedirect(route('admin.routers.create'))
        ->assertSessionHasErrors('user_id');

    $this->actingAs($admin)
        ->from(route('admin.routers.create'))
        ->post(route('admin.routers.store'), routerPayload($customer, [
            'mac_address' => 'not-a-mac',
        ]))
        ->assertRedirect(route('admin.routers.create'))
        ->assertSessionHasErrors('mac_address');

    $this->actingAs($admin)
        ->from(route('admin.routers.create'))
        ->post(route('admin.routers.store'), routerPayload($customer, [
            'genieacs_device_id' => '',
        ]))
        ->assertRedirect(route('admin.routers.create'))
        ->assertSessionHasErrors('genieacs_device_id');

    $this->actingAs($admin)
        ->from(route('admin.routers.create'))
        ->post(route('admin.routers.store'), routerPayload($customer, [
            'status' => 'not-a-status',
        ]))
        ->assertRedirect(route('admin.routers.create'))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->from(route('admin.routers.create'))
        ->post(route('admin.routers.store'), routerPayload($customer, [
            'manufacturer' => '',
            'model' => '',
        ]))
        ->assertRedirect(route('admin.routers.create'))
        ->assertSessionHasErrors(['manufacturer', 'model']);
});
