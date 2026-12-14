<?php

use App\Models\User;

test('root redirects guests to the dashboard', function () {
    $this->get('/')
        ->assertRedirect(route('dashboard'));
});

test('root redirects authenticated customers to the dashboard', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

test('authenticated customers reach the dashboard after following the root redirect', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard'));

    $this->followingRedirects()
        ->get('/')
        ->assertOk()
        ->assertSee(__('Welcome back, :name.', ['name' => $user->name]));
});
