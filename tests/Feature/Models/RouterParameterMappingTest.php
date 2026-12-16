<?php

use App\Models\RouterParameterMapping;

test('a router parameter mapping factory persists an enabled mapping', function () {
    $mapping = RouterParameterMapping::factory()->create();

    expect($mapping->exists)->toBeTrue();
    expect($mapping->enabled)->toBeTrue();
    expect($mapping->data_model)->toBe('TR-181');
});

test('a router parameter mapping has validation restriction defaults', function () {
    $mapping = RouterParameterMapping::factory()->create();

    expect($mapping->ssid_min_length)->toBe(1)
        ->and($mapping->ssid_max_length)->toBe(32)
        ->and($mapping->ssid_pattern)->toBeNull()
        ->and($mapping->password_min_length)->toBe(8)
        ->and($mapping->password_max_length)->toBe(63)
        ->and($mapping->password_pattern)->toBeNull();
});

test('validation restrictions are mass assignable and cast to integers', function () {
    $mapping = RouterParameterMapping::factory()->create([
        'ssid_min_length' => 3,
        'ssid_max_length' => 24,
        'ssid_pattern' => '/^[A-Za-z0-9 -]+$/',
        'password_min_length' => 10,
        'password_max_length' => 48,
        'password_pattern' => '/^[A-Za-z0-9!@#]+$/',
    ]);

    expect($mapping->refresh()->ssid_min_length)->toBe(3)
        ->and($mapping->ssid_max_length)->toBe(24)
        ->and($mapping->ssid_pattern)->toBe('/^[A-Za-z0-9 -]+$/')
        ->and($mapping->password_min_length)->toBe(10)
        ->and($mapping->password_max_length)->toBe(48)
        ->and($mapping->password_pattern)->toBe('/^[A-Za-z0-9!@#]+$/');
});

test('the for device scope matches firmware and falls back to generic mappings', function () {
    $generic = RouterParameterMapping::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => null,
    ]);
    $specific = RouterParameterMapping::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '2.0.0',
    ]);
    RouterParameterMapping::factory()->disabled()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '3.0.0',
    ]);

    expect(RouterParameterMapping::forDevice('DemoRouter', 'DR-1000', '2.0.0')->pluck('id')->all())
        ->toEqualCanonicalizing([$generic->id, $specific->id]);
});
