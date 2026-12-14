<?php

use App\Enums\RouterStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('a router belongs to a user and has many Wi-Fi change requests', function () {
    $user = User::factory()->create();
    $router = Router::factory()->for($user)->create();
    $requests = WifiChangeRequest::factory()->count(2)->recycle($user, $router)->create();

    expect($router->user->is($user))->toBeTrue();
    expect($router->wifiChangeRequests->pluck('id')->all())->toEqualCanonicalizing($requests->pluck('id')->all());
});

test('a router casts status to the router status enum', function () {
    $router = Router::factory()->online()->create();

    expect($router->status)->toBeInstanceOf(RouterStatus::class)->toBe(RouterStatus::Online);
});

test('the for user scope accepts a user model or identifier', function () {
    $user = User::factory()->create();
    $router = Router::factory()->for($user)->create();
    Router::factory()->create();

    expect(Router::forUser($user)->pluck('id')->all())->toBe([$router->id]);
    expect(Router::forUser($user->id)->pluck('id')->all())->toBe([$router->id]);
});

test('the latest first scope orders routers newest first with a stable tie breaker', function () {
    $user = User::factory()->create();
    $older = Router::factory()->for($user)->create(['created_at' => now()->subDay()]);
    $newer = Router::factory()->for($user)->create(['created_at' => now()->subHour()]);
    $sameTimestamp = Router::factory()->for($user)->create(['created_at' => $newer->created_at]);

    expect(Router::forUser($user)->latestFirst()->pluck('id')->all())
        ->toBe([$sameTimestamp->id, $newer->id, $older->id]);
});
