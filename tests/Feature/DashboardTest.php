<?php

use App\Enums\RouterStatus;
use App\Enums\WifiRequestStatus;
use App\Jobs\RefreshRouterInformation;
use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\RouterInformationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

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
        'mac_address' => 'AA:BB:CC:DD:EE:01',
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
        ->assertSee('OwnedBrand')
        ->assertSee('OwnedModel')
        ->assertSee('OWNED-SERIAL-001')
        ->assertSee('AA:BB:CC:DD:EE:01')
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
    $router = Router::factory()->for($user)->online()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'serial_number' => 'DEMO-SERIAL-0001',
        'firmware_version' => '1.0.0',
    ]);
    RouterParameterMapping::factory()->forDevice($router)->create();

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
        ->assertSee("We couldn't find your Wi-Fi router")
        ->assertSee('Please contact your internet provider for help.')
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

    Cache::put(RouterInformationService::cacheKey($router->id), [
        'ssid' => 'Demo-WiFi',
        'unavailableMessage' => null,
        'fetched_at' => now()->getTimestamp(),
    ], 600);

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

    expect($router->refresh()->status)->toBe(RouterStatus::Online);
});

test('dashboard uses fresh cached router information without dispatching a refresh', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    Cache::put(RouterInformationService::cacheKey($router->id), [
        'ssid' => 'Cached-WiFi',
        'unavailableMessage' => null,
        'fetched_at' => now()->getTimestamp(),
    ], 600);
    Queue::fake();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Cached-WiFi');

    Queue::assertNotPushed(RefreshRouterInformation::class);
});

test('dashboard returns stale cached router information and dispatches a refresh', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    Cache::put(RouterInformationService::cacheKey($router->id), [
        'ssid' => 'Stale-WiFi',
        'unavailableMessage' => null,
        'fetched_at' => now()->subSeconds(120)->getTimestamp(),
    ], 600);
    Queue::fake();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Stale-WiFi');

    Queue::assertPushed(RefreshRouterInformation::class, fn (RefreshRouterInformation $job): bool => $job->routerId === $router->id);
});

test('dashboard refreshes missing router information through the sync queue', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    RouterParameterMapping::factory()->forDevice($router)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Demo-WiFi');

    expect(Cache::get(RouterInformationService::cacheKey($router->id))['ssid'])->toBe('Demo-WiFi');
});

test('page render dispatches a refresh job instead of calling genieacs directly', function () {
    $user = User::factory()->active()->create();
    Router::factory()->for($user)->online()->create();
    Queue::fake();

    $client = Mockery::mock(GenieAcsClient::class);
    $client->shouldNotReceive('getDevice');
    $client->shouldNotReceive('getWifiSettings');
    $this->app->instance(GenieAcsClient::class, $client);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    Queue::assertPushed(RefreshRouterInformation::class);
});

test('a settings read failure keeps the online status from the device lookup', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    RouterParameterMapping::factory()->forDevice($router)->create();

    $client = Mockery::mock(GenieAcsClient::class);
    $client->shouldReceive('getDevice')->once()->andReturn([
        '_deviceId_' => $router->genieacs_device_id,
        'online' => true,
    ]);
    $client->shouldReceive('getWifiSettings')->once()->andThrow(new RuntimeException('NBI failure'));
    $this->app->instance(GenieAcsClient::class, $client);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('The current Wi-Fi name is not available right now.');

    expect($router->refresh()->status)->toBe(RouterStatus::Online);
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
    RouterParameterMapping::factory()->forDevice($router)->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    expect($router->refresh()->status)->toBe($expected);
})->with([
    'online' => [true, RouterStatus::Online],
    'offline' => [false, RouterStatus::Offline],
    'unknown' => [null, RouterStatus::Unknown],
]);
