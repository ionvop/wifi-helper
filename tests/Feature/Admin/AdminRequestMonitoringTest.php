<?php

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;

function monitoringRequest(User $customer, Router $router, string $ssid, string $state = 'failed'): WifiChangeRequest
{
    return WifiChangeRequest::factory()
        ->recycle($customer, $router)
        ->{$state}()
        ->create([
            'requested_ssid' => $ssid,
            'genieacs_task_id' => 'task-'.str()->slug($ssid),
        ]);
}

test('administrators see requests across all customers', function () {
    $admin = User::factory()->admin()->create();
    $first = User::factory()->active()->create(['name' => 'First Customer']);
    $second = User::factory()->active()->create(['name' => 'Second Customer']);
    $firstRouter = Router::factory()->for($first)->create(['model' => 'First-Model']);
    $secondRouter = Router::factory()->for($second)->create(['model' => 'Second-Model']);

    monitoringRequest($first, $firstRouter, 'First-SSID');
    monitoringRequest($second, $secondRouter, 'Second-SSID', 'timedOut');

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertOk()
        ->assertSee('First-SSID')
        ->assertSee('Second-SSID')
        ->assertSee('First Customer')
        ->assertSee('Second Customer');
});

test('requests never expose password replay fields', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();

    $wifiRequest = monitoringRequest($customer, $router, 'Secret-SSID');
    $wifiRequest->forceFill([
        'wifi_password_encrypted' => 'super-secret-password',
        'wifi_password_expires_at' => now()->addMinutes(2),
    ])->save();

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertOk()
        ->assertDontSee('super-secret-password')
        ->assertDontSee('wifi_password_encrypted');

    $this->actingAs($admin)
        ->get(route('admin.requests.show', $wifiRequest))
        ->assertOk()
        ->assertSee('Secret-SSID')
        ->assertDontSee('super-secret-password')
        ->assertDontSee('wifi_password_encrypted')
        ->assertDontSee('wifi_password_expires_at');
});

test('requests can be filtered by status, customer, router, ssid, and date', function () {
    $admin = User::factory()->admin()->create();
    $first = User::factory()->active()->create();
    $second = User::factory()->active()->create();
    $firstRouter = Router::factory()->for($first)->create();
    $secondRouter = Router::factory()->for($second)->create();

    $failed = monitoringRequest($first, $firstRouter, 'Filter-Failed');
    $successful = monitoringRequest($second, $secondRouter, 'Filter-Success', 'successful');
    $old = monitoringRequest($first, $firstRouter, 'Filter-Old', 'timedOut');
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['status' => 'failed']))
        ->assertOk()
        ->assertSee('Filter-Failed')
        ->assertDontSee('Filter-Success')
        ->assertDontSee('Filter-Old');

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['customer_id' => $second->id]))
        ->assertOk()
        ->assertSee('Filter-Success')
        ->assertDontSee('Filter-Failed');

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['router_id' => $firstRouter->id]))
        ->assertOk()
        ->assertSee('Filter-Failed')
        ->assertDontSee('Filter-Success');

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['ssid' => 'Filter-Success']))
        ->assertOk()
        ->assertSee('Filter-Success')
        ->assertDontSee('Filter-Failed');

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['from' => now()->subDay()->toDateString()]))
        ->assertOk()
        ->assertSee('Filter-Failed')
        ->assertDontSee('Filter-Old');

    $this->actingAs($admin)
        ->get(route('admin.requests.index', ['to' => now()->subDays(5)->toDateString()]))
        ->assertOk()
        ->assertSee('Filter-Old')
        ->assertDontSee('Filter-Failed');

    expect($successful->status->value)->toBe('successful')
        ->and($failed->status->value)->toBe('failed');
});

test('invalid request filters are rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.requests.index'))
        ->get(route('admin.requests.index', ['status' => 'not-a-status']))
        ->assertRedirect(route('admin.requests.index'))
        ->assertSessionHasErrors('status');
});

test('the request detail shows customer-safe error details', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create(['name' => 'Detail Customer']);
    $router = Router::factory()->for($customer)->create([
        'genieacs_device_id' => 'device-detail-1',
        'serial_number' => 'serial-detail-1',
    ]);

    $wifiRequest = monitoringRequest($customer, $router, 'Detail-SSID');
    $wifiRequest->forceFill([
        'error_message' => 'The Wi-Fi change could not be applied. Please try again.',
    ])->save();

    $this->actingAs($admin)
        ->get(route('admin.requests.show', $wifiRequest))
        ->assertOk()
        ->assertSee('Detail-SSID')
        ->assertSee('Detail Customer')
        ->assertSee('device-detail-1')
        ->assertSee('serial-detail-1')
        ->assertSee('The Wi-Fi change could not be applied. Please try again.');
});
