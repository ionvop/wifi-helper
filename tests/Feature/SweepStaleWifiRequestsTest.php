<?php

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;

function stalePendingRequest(array $attributes = []): WifiChangeRequest
{
    return WifiChangeRequest::factory()->pending()->create(array_merge([
        'submitted_at' => now()->subSeconds(150),
    ], $attributes));
}

test('the sweeper times out stale pending requests and clears replay material', function () {
    Log::spy();
    $request = stalePendingRequest();
    $request->forceFill([
        'wifi_password_encrypted' => encrypt('VerySecretWifiPassword123!'),
        'wifi_password_expires_at' => now()->addMinutes(2),
    ])->save();

    $this->artisan('wifi:sweep-stale-requests')
        ->assertSuccessful();

    $request->refresh();

    expect($request->status)->toBe(WifiRequestStatus::TimedOut)
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->error_message)->toBe('The Wi-Fi change took too long. Please try again.')
        ->and($request->wifi_password_encrypted)->toBeNull()
        ->and($request->wifi_password_expires_at)->toBeNull();

    Log::shouldHaveReceived('info')
        ->once()
        ->with('Stale Wi-Fi requests swept', Mockery::on(fn (array $context): bool => $context['count'] === 1 && $context['threshold_seconds'] === 100));
    Log::shouldHaveReceived('warning')->once();
});

test('the sweeper leaves fresh pending requests untouched', function () {
    $request = stalePendingRequest(['submitted_at' => now()->subSeconds(30)]);

    $this->artisan('wifi:sweep-stale-requests')
        ->assertSuccessful();

    expect($request->refresh()->status)->toBe(WifiRequestStatus::Pending);
});

test('the sweeper leaves processing and terminal requests untouched', function (WifiRequestStatus $status) {
    $request = stalePendingRequest(['status' => $status]);

    $this->artisan('wifi:sweep-stale-requests')
        ->assertSuccessful();

    expect($request->refresh()->status)->toBe($status);
})->with([
    WifiRequestStatus::Processing,
    WifiRequestStatus::Successful,
    WifiRequestStatus::Failed,
    WifiRequestStatus::TimedOut,
]);

test('the sweeper leaves pending requests without a submission time untouched', function () {
    $request = WifiChangeRequest::factory()->pending()->create();

    $this->artisan('wifi:sweep-stale-requests')
        ->assertSuccessful();

    expect($request->refresh()->status)->toBe(WifiRequestStatus::Pending);
});

test('the sweeper honors a threshold override', function () {
    $request = stalePendingRequest(['submitted_at' => now()->subSeconds(30)]);

    $this->artisan('wifi:sweep-stale-requests', ['--threshold-seconds' => 20])
        ->assertSuccessful();

    expect($request->refresh()->status)->toBe(WifiRequestStatus::TimedOut);
});

test('the sweeper is idempotent', function () {
    $request = stalePendingRequest();

    $this->artisan('wifi:sweep-stale-requests')->assertSuccessful();
    $this->artisan('wifi:sweep-stale-requests')->assertSuccessful();

    expect($request->refresh()->status)->toBe(WifiRequestStatus::TimedOut)
        ->and($request->completed_at)->not->toBeNull();
});

test('the sweeper is scheduled every minute without overlap on one server', function () {
    $this->artisan('schedule:list')->assertSuccessful();

    $events = app(Schedule::class)->events();
    $event = collect($events)->first(
        fn ($event): bool => str_contains((string) $event->command, 'wifi:sweep-stale-requests'),
    );

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});
