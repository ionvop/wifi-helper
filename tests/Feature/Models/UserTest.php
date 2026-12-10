<?php

use App\Enums\AccountStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('a user has many routers and Wi-Fi change requests', function () {
    $user = User::factory()->create();
    $routers = Router::factory()->count(2)->recycle($user)->create();
    $requests = WifiChangeRequest::factory()->count(3)->recycle($user, $routers->first())->create();

    expect($user->routers->pluck('id')->all())->toEqualCanonicalizing($routers->pluck('id')->all());
    expect($user->wifiChangeRequests->pluck('id')->all())->toEqualCanonicalizing($requests->pluck('id')->all());
});

test('a user casts status to the account status enum', function () {
    $user = User::factory()->suspended()->create();

    expect($user->status)->toBeInstanceOf(AccountStatus::class)->toBe(AccountStatus::Suspended);
});

test('the active scope excludes suspended and inactive accounts', function () {
    $active = User::factory()->active()->create();
    User::factory()->suspended()->create();
    User::factory()->inactive()->create();

    expect(User::active()->pluck('id')->all())->toBe([$active->id]);
});
