<?php

use App\Models\User;

test('an active administrator sees the admin shell', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin Person']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Operations overview')
        ->assertSee('Dashboard')
        ->assertSee('Customers')
        ->assertSee('Routers')
        ->assertSee('Parameter mappings')
        ->assertSee('Requests')
        ->assertSee('Audit log')
        ->assertSee('Admin Person')
        ->assertDontSee('manifest.json')
        ->assertDontSee('service-worker.js')
        ->assertDontSee('data-pwa-update-banner')
        ->assertDontSee('data-pwa-offline-warning')
        ->assertDontSee('Change Wi-Fi');
});
