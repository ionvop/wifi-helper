<?php

use App\Enums\RouterStatus;
use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Support\Facades\DB;

test('dashboard shows only the authenticated customer data', function () {
    $user = User::factory()->active()->create([
        'name' => 'Dashboard Customer',
        'isp_customer_id' => 'ISP-DASH-001',
    ]);
    $otherUser = User::factory()->active()->create([
        'name' => 'Other Customer',
        'isp_customer_id' => 'ISP-OTHER-001',
    ]);

    $router = Router::factory()->for($user)->online()->create([
        'manufacturer' => 'OwnedBrand',
        'model' => 'OwnedModel',
        'serial_number' => 'OWNED-SERIAL-001',
        'firmware_version' => '9.9.9',
    ]);
    $otherRouter = Router::factory()->for($otherUser)->create([
        'manufacturer' => 'ForeignBrand',
        'model' => 'ForeignModel',
        'serial_number' => 'FOREIGN-SERIAL-001',
    ]);

    $request = WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Owned-WiFi',
    ]);
    $otherRequest = WifiChangeRequest::factory()->recycle($otherUser, $otherRouter)->successful()->create([
        'requested_ssid' => 'Foreign-WiFi',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Dashboard Customer')
        ->assertSee('ISP-DASH-001')
        ->assertSee('OwnedBrand')
        ->assertSee('OwnedModel')
        ->assertSee('OWNED-SERIAL-001')
        ->assertSee('9.9.9')
        ->assertSee('Owned-WiFi')
        ->assertDontSee('Other Customer')
        ->assertDontSee('ISP-OTHER-001')
        ->assertDontSee('ForeignBrand')
        ->assertDontSee('ForeignModel')
        ->assertDontSee('FOREIGN-SERIAL-001')
        ->assertDontSee('Foreign-WiFi');

    expect($router->status)->toBe(RouterStatus::Online)
        ->and($request->status)->toBe(WifiRequestStatus::Successful)
        ->and($otherRouter->user_id)->toBe($otherUser->id)
        ->and($otherRequest->user_id)->toBe($otherUser->id);
});

test('dashboard shows the assigned router and ssid from the mock client', function () {
    $user = User::factory()->active()->create();
    Router::factory()->for($user)->online()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'serial_number' => 'DEMO-SERIAL-0001',
        'firmware_version' => '1.0.0',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('DemoRouter')
        ->assertSee('DR-1000')
        ->assertSee('DEMO-SERIAL-0001')
        ->assertSee('1.0.0')
        ->assertSee('Online')
        ->assertSee('Demo-WiFi');
});

test('customer with no router sees the missing router message', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('No router assigned')
        ->assertSee('We could not find a router assigned to your account.')
        ->assertDontSee('Current Wi-Fi name (SSID)');
});

test('dashboard query count remains stable with multiple routers and requests', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();

    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'created_at' => now()->subDay(),
    ]);

    for ($index = 0; $index < 5; $index++) {
        Router::factory()->for($user)->create();
        WifiChangeRequest::factory()->recycle($user, $router)->pending()->create();
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(8);
});

test('dashboard hides ssid retrieval failures behind a customer safe message', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();

    $failingClient = Mockery::mock(GenieAcsClient::class);
    $failingClient->shouldReceive('getDevice')->andThrow(new RuntimeException('NBI failure at /api/device'));
    $failingClient->shouldReceive('getWifiSettings')->andThrow(new RuntimeException('NBI failure at /api/device'));
    $this->app->instance(GenieAcsClient::class, $failingClient);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('The current Wi-Fi name is not available right now.')
        ->assertDontSee('NBI failure')
        ->assertDontSee('/api/device')
        ->assertDontSee('passwordParameter');

    expect($router->refresh()->status)->toBe(RouterStatus::Offline);
});

test('dashboard persists live router availability from genieacs', function (?bool $rawOnline, RouterStatus $expected) {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();

    $client = Mockery::mock(GenieAcsClient::class);
    $client->shouldReceive('getDevice')->once()->andReturn([
        '_deviceId_' => $router->genieacs_device_id,
        'online' => $rawOnline,
    ]);
    $client->shouldReceive('getWifiSettings')->once()->andReturn(['ssid' => 'Demo-WiFi']);
    $this->app->instance(GenieAcsClient::class, $client);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    expect($router->refresh()->status)->toBe($expected);
})->with([
    'online' => [true, RouterStatus::Online],
    'offline' => [false, RouterStatus::Offline],
    'unknown' => [null, RouterStatus::Unknown],
]);
