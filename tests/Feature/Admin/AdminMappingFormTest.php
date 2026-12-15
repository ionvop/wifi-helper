<?php

use App\Models\AdminAuditLog;
use App\Models\RouterParameterMapping;
use App\Models\User;

function mappingPayload(array $overrides = []): array
{
    return [
        'manufacturer' => 'Acme',
        'model' => 'AX-1',
        'firmware_version' => '1.0.0',
        'data_model' => 'TR-098',
        'ssid_parameter' => 'Device.WiFi.SSID.1.SSID',
        'password_parameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'enabled' => '1',
        ...$overrides,
    ];
}

test('an administrator can create a parameter mapping', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.mappings.store'), mappingPayload())
        ->assertRedirect();

    $mapping = RouterParameterMapping::query()->where('model', 'AX-1')->firstOrFail();

    expect($mapping->data_model)->toBe('TR-098')
        ->and($mapping->enabled)->toBeTrue();

    $log = AdminAuditLog::query()->where('action', 'mapping.created')->firstOrFail();

    expect($log->auditable_id)->toBe($mapping->id)
        ->and($log->changes['data_model'])->toBe('TR-098');
});

test('an administrator can update a mapping including data_model', function () {
    $admin = User::factory()->admin()->create();
    $mapping = RouterParameterMapping::factory()->create([
        'data_model' => 'TR-098',
        'enabled' => true,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.mappings.update', $mapping), mappingPayload([
            'manufacturer' => $mapping->manufacturer,
            'model' => $mapping->model,
            'data_model' => 'TR-181',
            'enabled' => '0',
        ]))
        ->assertRedirect(route('admin.mappings.edit', $mapping));

    $fresh = $mapping->refresh();

    expect($fresh->data_model)->toBe('TR-181')
        ->and($fresh->enabled)->toBeFalse();

    $log = AdminAuditLog::query()->where('action', 'mapping.updated')->firstOrFail();

    expect($log->changes['data_model'])->toBe(['from' => 'TR-098', 'to' => 'TR-181'])
        ->and($log->changes['enabled'])->toBe(['from' => true, 'to' => false]);
});

test('a null firmware fallback can be created', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.mappings.store'), mappingPayload([
            'firmware_version' => '',
        ]))
        ->assertRedirect();

    expect(RouterParameterMapping::query()->where('model', 'AX-1')->firstOrFail()->firmware_version)->toBeNull();
});

test('the mapping create and edit forms render', function () {
    $admin = User::factory()->admin()->create();
    $mapping = RouterParameterMapping::factory()->create(['model' => 'Render-Model']);

    $this->actingAs($admin)
        ->get(route('admin.mappings.create'))
        ->assertOk()
        ->assertSee('Create mapping');

    $this->actingAs($admin)
        ->get(route('admin.mappings.edit', $mapping))
        ->assertOk()
        ->assertSee('Edit mapping')
        ->assertSee('Render-Model');
});

test('mapping validation rejects missing fields and invalid data models', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.mappings.create'))
        ->post(route('admin.mappings.store'), [])
        ->assertRedirect(route('admin.mappings.create'))
        ->assertSessionHasErrors([
            'manufacturer',
            'model',
            'data_model',
            'ssid_parameter',
            'password_parameter',
        ]);

    $this->actingAs($admin)
        ->from(route('admin.mappings.create'))
        ->post(route('admin.mappings.store'), mappingPayload([
            'data_model' => 'TR-999',
        ]))
        ->assertRedirect(route('admin.mappings.create'))
        ->assertSessionHasErrors('data_model');
});
