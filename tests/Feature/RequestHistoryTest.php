<?php

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Support\Facades\DB;

function historyRequestUser(): array
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();

    return [$user, $router];
}

test('history is paginated and ordered newest first', function () {
    [$user, $router] = historyRequestUser();

    $oldest = WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Oldest-WiFi',
        'created_at' => now()->subDays(20),
    ]);

    for ($index = 1; $index <= 15; $index++) {
        WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
            'requested_ssid' => 'Newer-WiFi-'.$index,
            'created_at' => now()->subDays(20 - $index),
        ]);
    }

    $firstPage = $this->actingAs($user)
        ->get(route('wifi.requests.history'))
        ->assertOk()
        ->assertSee('Newer-WiFi-15')
        ->assertSee('Newer-WiFi-1')
        ->assertDontSee('Oldest-WiFi');

    expect($firstPage->viewData('requests')->first()->id)->toBe(
        WifiChangeRequest::forUser($user)->latestFirst()->firstOrFail()->id
    );

    $this->actingAs($user)
        ->get(route('wifi.requests.history', ['page' => 2]))
        ->assertOk()
        ->assertSee('Oldest-WiFi')
        ->assertDontSee('Newer-WiFi-15');
});

test('history shows only the authenticated customers requests', function () {
    [$user, $router] = historyRequestUser();
    [$otherUser, $otherRouter] = historyRequestUser();

    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Owned-History-WiFi',
    ]);
    WifiChangeRequest::factory()->recycle($otherUser, $otherRouter)->successful()->create([
        'requested_ssid' => 'Foreign-History-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.history'))
        ->assertOk()
        ->assertSee('Owned-History-WiFi')
        ->assertDontSee('Foreign-History-WiFi');
});

test('history shows completion time when available', function () {
    [$user, $router] = historyRequestUser();
    $completedAt = now()->subMinutes(9)->setSeconds(0);

    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Completed-WiFi',
        'completed_at' => $completedAt,
    ]);
    WifiChangeRequest::factory()->recycle($user, $router)->processing()->create([
        'requested_ssid' => 'Active-WiFi',
    ]);

    $this->actingAs($user)
        ->get(route('wifi.requests.history'))
        ->assertOk()
        ->assertSee('Completed-WiFi')
        ->assertSee($completedAt->format('Y-m-d H:i'))
        ->assertSee('Active-WiFi')
        ->assertSee('Successful')
        ->assertSee('Processing');
});

test('history never contains password fields', function () {
    [$user, $router] = historyRequestUser();
    $password = 'NeverShowThisPassword123!';

    $request = WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Safe-History-WiFi',
    ]);
    $request->forceFill(['wifi_password_encrypted' => $password])->save();

    $response = $this->actingAs($user)
        ->get(route('wifi.requests.history'))
        ->assertOk()
        ->assertSee('Safe-History-WiFi');

    $requests = $response->viewData('requests');

    expect($response->getContent())->not->toContain($password)
        ->and($response->getContent())->not->toContain('wifi_password_encrypted')
        ->and($response->getContent())->not->toContain('wifi_password_expires_at')
        ->and($requests->first()->getAttributes())->not->toHaveKey('wifi_password_encrypted')
        ->and($requests->first()->getAttributes())->not->toHaveKey('wifi_password_expires_at')
        ->and($request->wifi_password_encrypted)->toBe($password);
});

test('history json response never contains password fields', function () {
    [$user, $router] = historyRequestUser();
    $password = 'NeverShowThisInJson123!';

    $request = WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
        'requested_ssid' => 'Safe-Json-WiFi',
    ]);
    $request->forceFill(['wifi_password_encrypted' => $password])->save();

    $response = $this->actingAs($user)
        ->getJson(route('wifi.requests.history'))
        ->assertOk();

    expect($response->getContent())->not->toContain($password)
        ->and($response->getContent())->not->toContain('wifi_password_encrypted')
        ->and($response->getContent())->not->toContain('wifi_password_expires_at');
});

test('history query count remains stable with many requests', function () {
    [$user, $router] = historyRequestUser();

    WifiChangeRequest::factory()->count(30)->recycle($user, $router)->successful()->create();

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($user)->get(route('wifi.requests.history'))->assertOk();

        $queryCount = count((array) DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(8);
});

test('guests cannot access history', function () {
    $this->get(route('wifi.requests.history'))
        ->assertRedirect(route('login'));

    $this->getJson(route('wifi.requests.history'))
        ->assertUnauthorized();
});
