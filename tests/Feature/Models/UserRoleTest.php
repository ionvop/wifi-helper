<?php

use App\Enums\UserRole;
use App\Models\User;

test('new users default to the customer role', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->isAdmin())->toBeFalse();
});

test('the admin factory state creates an administrator', function () {
    $user = User::factory()->admin()->create();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->isAdmin())->toBeTrue();
});

test('the customers scope excludes administrators', function () {
    $customer = User::factory()->create();
    User::factory()->admin()->create();

    $customers = User::customers()->pluck('id');

    expect($customers)->toHaveCount(1)
        ->and($customers->first())->toBe($customer->id);
});

test('the role enum exposes labels', function () {
    expect(UserRole::Customer->label())->toBe('Customer')
        ->and(UserRole::Admin->label())->toBe('Administrator');
});
