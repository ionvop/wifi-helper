<?php

use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Livewire\Livewire;

function statusRequestUser(): array
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();

    return [$user, $router];
}

test('status page shows the authenticated customers request only', function () {
    [$user, $router] = statusRequestUser();
    [, $otherRouter] = statusRequestUser();

    $request = WifiChangeRequest::factory()->recycle($user, $router)->processing()->create([
        'requested_ssid' => 'Owned-Status-WiFi',
    ]);
    WifiChangeRequest::factory()->recycle(User::factory()->active()->create(), $otherRouter)->processing()->create([
        'requested_ssid' => 'Foreign-Status-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.status', $request))
        ->assertOk()
        ->assertSee('Owned-Status-WiFi')
        ->assertSee('#'.$request->id)
        ->assertSee('Updating')
        ->assertSee('data-status="processing"', false)
        ->assertDontSee('Foreign-Status-WiFi');
});

test('pending requests explain that they are waiting for the router', function () {
    [$user, $router] = statusRequestUser();
    $request = WifiChangeRequest::factory()->recycle($user, $router)->pending()->create([
        'requested_ssid' => 'Pending-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.status', $request))
        ->assertOk()
        ->assertSee('waiting for your router to become available');
});

test('status page shows request details and a customer safe error message', function () {
    [$user, $router] = statusRequestUser();
    $submittedAt = now()->subMinutes(20)->setSeconds(0);

    $request = WifiChangeRequest::factory()->recycle($user, $router)->failed()->create([
        'requested_ssid' => 'Failed-WiFi',
        'submitted_at' => $submittedAt,
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.status', $request))
        ->assertOk()
        ->assertSee('#'.$request->id)
        ->assertSee("Didn't work")
        ->assertSee('data-status="failed"', false)
        ->assertSee($submittedAt->format('Y-m-d H:i'))
        ->assertSee('Failed-WiFi')
        ->assertSee('The Wi-Fi change could not be applied. Please try again.')
        ->assertDontSee('mock GenieACS');
});

test('status page without an id shows the latest request', function () {
    [$user, $router] = statusRequestUser();

    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Older-WiFi',
        'created_at' => now()->subDay(),
    ]);
    $latest = WifiChangeRequest::factory()->recycle($user, $router)->processing()->create([
        'requested_ssid' => 'Latest-WiFi',
        'created_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.status'))
        ->assertOk()
        ->assertSee('Latest-WiFi')
        ->assertSee('#'.$latest->id)
        ->assertDontSee('Older-WiFi');
});

test('status page shows an empty state when the customer has no requests', function () {
    [$user] = statusRequestUser();

    $this->actingAs($user)
        ->get(route('wifi.requests.status'))
        ->assertOk()
        ->assertSee('No changes yet')
        ->assertSee('Change your Wi-Fi');
});

test('active request page refreshes status from the database', function () {
    [$user, $router] = statusRequestUser();

    $request = WifiChangeRequest::factory()->recycle($user, $router)->processing()->create([
        'requested_ssid' => 'Refresh-WiFi',
    ]);

    $this->actingAs($user);

    $component = Livewire::test('request-status-poller', ['wifiChangeRequestId' => $request->id])
        ->assertSet('wifiChangeRequestId', $request->id)
        ->assertSee('Updating')
        ->assertSee('data-status="processing"', false)
        ->assertSeeHtml('wire:poll.3000ms="refreshStatus"');

    $request->forceFill([
        'status' => WifiRequestStatus::Successful,
        'completed_at' => now()->setSeconds(0),
    ])->save();

    $component->call('refreshStatus')
        ->assertSee('Done')
        ->assertSee('data-status="successful"', false)
        ->assertDontSeeHtml('wire:poll.3000ms="refreshStatus"');
});

test('another customers request id returns not found', function () {
    [$user] = statusRequestUser();
    [$otherUser, $otherRouter] = statusRequestUser();

    $foreignRequest = WifiChangeRequest::factory()->recycle($otherUser, $otherRouter)->processing()->create([
        'requested_ssid' => 'Foreign-Private-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.status', $foreignRequest))
        ->assertNotFound()
        ->assertDontSee('Foreign-Private-WiFi');

    Livewire::test('request-status-poller', ['wifiChangeRequestId' => $foreignRequest->id])
        ->assertStatus(404);
});

test('guests cannot access the status page', function () {
    $request = WifiChangeRequest::factory()->create();

    $this->get(route('wifi.requests.status', $request))
        ->assertRedirect(route('login'));

    $this->getJson(route('wifi.requests.status', $request))
        ->assertUnauthorized();
});
