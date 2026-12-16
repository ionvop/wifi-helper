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
        'ssid_min_length' => '1',
        'ssid_max_length' => '32',
        'ssid_pattern' => '',
        'password_min_length' => '8',
        'password_max_length' => '63',
        'password_pattern' => '',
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

test('an administrator can create a mapping with validation restrictions', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.mappings.store'), mappingPayload([
            'ssid_min_length' => '3',
            'ssid_max_length' => '24',
            'ssid_pattern' => '/^[A-Za-z0-9 -]+$/',
            'password_min_length' => '10',
            'password_max_length' => '48',
            'password_pattern' => '/^[A-Za-z0-9!@#]+$/',
        ]))
        ->assertRedirect();

    $mapping = RouterParameterMapping::query()->where('model', 'AX-1')->firstOrFail();

    expect($mapping->ssid_min_length)->toBe(3)
        ->and($mapping->ssid_max_length)->toBe(24)
        ->and($mapping->ssid_pattern)->toBe('/^[A-Za-z0-9 -]+$/')
        ->and($mapping->password_min_length)->toBe(10)
        ->and($mapping->password_max_length)->toBe(48)
        ->and($mapping->password_pattern)->toBe('/^[A-Za-z0-9!@#]+$/');

    $log = AdminAuditLog::query()->where('action', 'mapping.created')->firstOrFail();

    expect($log->changes['ssid_min_length'])->toBe(3)
        ->and($log->changes['password_pattern'])->toBe('/^[A-Za-z0-9!@#]+$/');
});

test('an administrator can update mapping validation restrictions', function () {
    $admin = User::factory()->admin()->create();
    $mapping = RouterParameterMapping::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.mappings.update', $mapping), mappingPayload([
            'manufacturer' => $mapping->manufacturer,
            'model' => $mapping->model,
            'ssid_min_length' => '4',
            'ssid_max_length' => '20',
            'password_min_length' => '12',
            'password_max_length' => '40',
        ]))
        ->assertRedirect(route('admin.mappings.edit', $mapping));

    $fresh = $mapping->refresh();

    expect($fresh->ssid_min_length)->toBe(4)
        ->and($fresh->ssid_max_length)->toBe(20)
        ->and($fresh->password_min_length)->toBe(12)
        ->and($fresh->password_max_length)->toBe(40);

    $log = AdminAuditLog::query()->where('action', 'mapping.updated')->firstOrFail();

    expect($log->changes['ssid_min_length'])->toBe(['from' => 1, 'to' => 4])
        ->and($log->changes['password_max_length'])->toBe(['from' => 63, 'to' => 40]);
});

test('mapping validation rejects out of range lengths and invalid patterns', function (array $overrides, string $field) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.mappings.create'))
        ->post(route('admin.mappings.store'), mappingPayload($overrides))
        ->assertRedirect(route('admin.mappings.create'))
        ->assertSessionHasErrors($field);
})->with([
    'ssid min too low' => [['ssid_min_length' => '0'], 'ssid_min_length'],
    'ssid max too high' => [['ssid_max_length' => '33'], 'ssid_max_length'],
    'ssid max below min' => [['ssid_min_length' => '10', 'ssid_max_length' => '5'], 'ssid_max_length'],
    'password min too low' => [['password_min_length' => '0'], 'password_min_length'],
    'password max too high' => [['password_max_length' => '64'], 'password_max_length'],
    'password max below min' => [['password_min_length' => '20', 'password_max_length' => '10'], 'password_max_length'],
    'invalid ssid pattern' => [['ssid_pattern' => '[unclosed'], 'ssid_pattern'],
    'invalid password pattern' => [['password_pattern' => '(unclosed'], 'password_pattern'],
]);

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
        ->assertSee('Create mapping')
        ->assertSee('SSID minimum length')
        ->assertSee('Password pattern (optional)');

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
