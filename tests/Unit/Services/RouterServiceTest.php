<?php

use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Services\RouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

uses(TestCase::class)->use(RefreshDatabase::class);

test('resolves the exact firmware mapping', function () {
    $router = Router::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '1.0.0',
    ]);
    $exact = RouterParameterMapping::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '1.0.0',
    ]);
    RouterParameterMapping::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => null,
    ]);

    expect((new RouterService)->resolveMapping($router)?->id)->toBe($exact->id);
});

test('falls back to a firmware agnostic mapping', function () {
    $router = Router::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '9.9.9',
    ]);
    $fallback = RouterParameterMapping::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => null,
    ]);

    expect((new RouterService)->resolveMapping($router)?->id)->toBe($fallback->id);
});

test('ignores disabled mappings', function () {
    $router = Router::factory()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '1.0.0',
    ]);
    RouterParameterMapping::factory()->disabled()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'firmware_version' => '1.0.0',
    ]);

    expect((new RouterService)->resolveMapping($router))->toBeNull();
});

test('returns null for unsupported routers', function () {
    $router = Router::factory()->create([
        'manufacturer' => 'UnsupportedBrand',
        'model' => 'UNKNOWN',
        'firmware_version' => '1.0.0',
    ]);

    expect((new RouterService)->resolveMapping($router))->toBeNull();
});
