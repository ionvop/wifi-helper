<?php

use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

test('a Wi-Fi change request belongs to a router and a user', function () {
    $user = User::factory()->create();
    $router = Router::factory()->for($user)->create();
    $request = WifiChangeRequest::factory()->for($router)->for($user)->create();

    expect($request->router->is($router))->toBeTrue();
    expect($request->user->is($user))->toBeTrue();
});

test('a Wi-Fi change request casts status, attempts, and timestamps', function () {
    $request = WifiChangeRequest::factory()->successful()->create();

    expect($request->status)->toBeInstanceOf(WifiRequestStatus::class)->toBe(WifiRequestStatus::Successful);
    expect($request->attempts)->toBeInt()->toBe(1);
    expect($request->submitted_at)->toBeInstanceOf(CarbonImmutable::class);
    expect($request->completed_at)->toBeInstanceOf(CarbonImmutable::class);
});

test('the Wi-Fi change requests table has no password column', function () {
    $columns = Schema::getColumnListing('wifi_change_requests');

    expect($columns)->not->toContain('password');
    expect($columns)->not->toContain('wifi_password');
});

test('password replay fields are hidden and not mass assignable', function () {
    $request = WifiChangeRequest::factory()->create();
    $request->forceFill([
        'wifi_password_encrypted' => 'NeverSerializeThisPassword123!',
        'wifi_password_expires_at' => now()->addMinute(),
    ])->save();

    $array = $request->refresh()->toArray();

    expect($request->getHidden())->toContain('wifi_password_encrypted', 'wifi_password_expires_at')
        ->and($request->getFillable())->not->toContain('wifi_password_encrypted', 'wifi_password_expires_at')
        ->and($array)->not->toHaveKey('wifi_password_encrypted')
        ->and($array)->not->toHaveKey('wifi_password_expires_at');
});
