<?php

use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('scoped queries exclude another customer routers and requests', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $ownerRouter = Router::factory()->for($owner)->create();
    $otherRouter = Router::factory()->for($other)->create();
    $ownerRequest = WifiChangeRequest::factory()->for($ownerRouter)->for($owner)->create();
    $otherRequest = WifiChangeRequest::factory()->for($otherRouter)->for($other)->create();

    expect(Router::forUser($owner)->pluck('id')->all())->toBe([$ownerRouter->id]);
    expect(WifiChangeRequest::forUser($owner)->pluck('id')->all())->toBe([$ownerRequest->id]);
    expect(Router::forUser($owner)->find($otherRouter->id))->toBeNull();
    expect(WifiChangeRequest::forUser($owner)->find($otherRequest->id))->toBeNull();
});

test('active requests exclude terminal statuses', function () {
    $user = User::factory()->create();
    $router = Router::factory()->for($user)->create();
    $pending = WifiChangeRequest::factory()->recycle($user, $router)->pending()->create();
    $processing = WifiChangeRequest::factory()->recycle($user, $router)->create([
        'status' => WifiRequestStatus::Processing,
    ]);
    WifiChangeRequest::factory()->recycle($user, $router)->successful()->create();
    WifiChangeRequest::factory()->recycle($user, $router)->failed()->create();

    expect(WifiChangeRequest::active()->pluck('id')->all())->toEqualCanonicalizing([$pending->id, $processing->id]);
});

test('latest first orders requests newest first with a stable tie breaker', function () {
    $user = User::factory()->create();
    $router = Router::factory()->for($user)->create();
    $older = WifiChangeRequest::factory()->recycle($user, $router)->create([
        'created_at' => now()->subHour(),
    ]);
    $newer = WifiChangeRequest::factory()->recycle($user, $router)->create([
        'created_at' => now(),
    ]);

    expect(WifiChangeRequest::latestFirst()->pluck('id')->all())->toBe([$newer->id, $older->id]);
});
