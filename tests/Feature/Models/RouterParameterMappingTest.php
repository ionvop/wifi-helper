<?php

use App\Models\RouterParameterMapping;

test('a router parameter mapping factory persists an enabled mapping', function () {
    $mapping = RouterParameterMapping::factory()->create();

    expect($mapping->exists)->toBeTrue();
    expect($mapping->enabled)->toBeTrue();
    expect($mapping->data_model)->toBe('TR-181');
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
