<?php

use App\Models\User;

test('active accounts can access the dashboard', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($user->name);
});

test('ineligible accounts are logged out and redirected to login', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('auth.inactive'));

    $this->assertGuest();
})->with(['suspended', 'inactive']);

test('ineligible json requests return 403 and are logged out', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)
        ->getJson(route('dashboard'))
        ->assertForbidden()
        ->assertJsonPath('message', __('auth.inactive'));

    $this->assertGuest();
})->with(['suspended', 'inactive']);
