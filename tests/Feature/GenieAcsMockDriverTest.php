<?php

use App\Models\Router;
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
    Router::factory()->for($user)->online()->create([
        'manufacturer' => 'DemoRouter',
        'model' => 'DR-1000',
        'serial_number' => 'DEMO-SERIAL-0001',
    ]);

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
