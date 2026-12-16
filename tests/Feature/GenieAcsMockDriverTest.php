<?php

use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\GenieAcsApiClient;
use App\Services\GenieACS\MockGenieAcsClient;

test('the mock driver resolves and serves the dashboard without real nbi access', function () {
    config()->set('genieacs.driver', 'mock');
    config()->set('genieacs.base_url', 'https://secret-acs.example.com');
    config()->set('genieacs.username', 'secret-user');
    config()->set('genieacs.password', 'secret-password');

    expect(app(GenieAcsClient::class))->toBeInstanceOf(MockGenieAcsClient::class);

    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'serial_number' => 'DEMO-SERIAL-0001',
    ]);
    RouterParameterMapping::factory()->forDevice($router)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Demo-WiFi')
        ->assertDontSee('https://secret-acs.example.com')
        ->assertDontSee('secret-user')
        ->assertDontSee('secret-password')
        ->assertDontSee('7557');
});

test('the api driver resolves the http client', function () {
    config()->set('genieacs.driver', 'api');

    expect(app(GenieAcsClient::class))->toBeInstanceOf(GenieAcsApiClient::class);
});

test('the mock task completes after the simulated delay and shares state across instances', function () {
    $client = app(GenieAcsClient::class);

    $task = $client->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'NeverEchoThisPassword123!',
    ]);

    expect($task['status'])->toBe('queued');

    // A fresh resolution simulates the monitor job running in a separate process.
    $monitor = app(GenieAcsClient::class);

    expect($monitor->getTask($task['_id'])['status'])->toBe('queued');

    $this->travel(6)->seconds();

    expect($monitor->getTask($task['_id'])['status'])->toBe('done')
        ->and($monitor->getWifiSettings('device-1')['ssid'])->toBe('New-WiFi');
});
