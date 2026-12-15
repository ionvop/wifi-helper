<?php

use App\Models\AdminAuditLog;
use App\Models\RouterParameterMapping;
use App\Models\User;

function mappingFixture(): array
{
    $enabled = RouterParameterMapping::factory()->create([
        'manufacturer' => 'EnabledBrand',
        'model' => 'EnabledModel',
        'data_model' => 'TR-181',
        'enabled' => true,
    ]);

    $disabled = RouterParameterMapping::factory()->disabled()->create([
        'manufacturer' => 'DisabledBrand',
        'model' => 'DisabledModel',
        'data_model' => 'TR-098',
    ]);

    return [$enabled, $disabled];
}

test('the mapping list can be searched and filtered by enabled state', function () {
    $admin = User::factory()->admin()->create();
    mappingFixture();

    $this->actingAs($admin)
        ->get(route('admin.mappings.index', ['q' => 'EnabledBrand']))
        ->assertOk()
        ->assertSee('EnabledModel')
        ->assertDontSee('DisabledModel');

    $this->actingAs($admin)
        ->get(route('admin.mappings.index', ['enabled' => '0']))
        ->assertOk()
        ->assertSee('DisabledModel')
        ->assertDontSee('EnabledModel');
});

test('an administrator can toggle a mapping and the change is audited', function () {
    $admin = User::factory()->admin()->create();
    [$mapping] = mappingFixture();

    $this->actingAs($admin)
        ->patch(route('admin.mappings.toggle', $mapping))
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($mapping->refresh()->enabled)->toBeFalse();

    $log = AdminAuditLog::query()->where('action', 'mapping.toggled')->firstOrFail();

    expect($log->auditable_id)->toBe($mapping->id)
        ->and($log->changes['enabled'])->toBe(['from' => true, 'to' => false]);
});

test('data_model is mass assignable', function () {
    $mapping = RouterParameterMapping::create([
        'manufacturer' => 'MassBrand',
        'model' => 'MassModel',
        'firmware_version' => null,
        'data_model' => 'TR-098',
        'ssid_parameter' => 'Device.WiFi.SSID.1.SSID',
        'password_parameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'enabled' => true,
    ]);

    expect($mapping->refresh()->data_model)->toBe('TR-098');
});

test('customers cannot access mapping management', function () {
    $customer = User::factory()->active()->create();

    $this->actingAs($customer)
        ->get(route('admin.mappings.index'))
        ->assertForbidden();
});
