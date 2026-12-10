<?php

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('owner can view assigned router details', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create([
        'manufacturer' => 'OwnerBrand',
        'model' => 'OWNER-1000',
        'serial_number' => 'OWNER-SERIAL-001',
        'firmware_version' => '2.3.4',
    ]);
    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Owner-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('router.show', $router))
        ->assertOk()
        ->assertSee('OwnerBrand')
        ->assertSee('OWNER-1000')
        ->assertSee('OWNER-SERIAL-001')
        ->assertSee('2.3.4')
        ->assertSee('Online')
        ->assertSee('Demo-WiFi')
        ->assertSee('Owner-WiFi');
});

test('customer cannot access another customer router route', function () {
    $user = User::factory()->active()->create();
    $otherUser = User::factory()->active()->create();
    $otherRouter = Router::factory()->for($otherUser)->create([
        'serial_number' => 'FOREIGN-SERIAL-002',
    ]);

    $this->actingAs($user)
        ->get(route('router.show', $otherRouter))
        ->assertNotFound()
        ->assertDontSee('FOREIGN-SERIAL-002');
});
