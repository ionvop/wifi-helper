<?php

use App\Models\User;

test('guests are redirected to login from the pwa install guide', function () {
    $this->get(route('pwa.install'))
        ->assertRedirect(route('login'));
});

test('active customers can view the pwa install guide', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('pwa.install'))
        ->assertOk()
        ->assertSee('Install Wi-Fi Helper')
        ->assertSee('Android')
        ->assertSee('iPhone')
        ->assertSee('Desktop');
});

test('suspended customers cannot access the pwa install guide', function () {
    $user = User::factory()->suspended()->create();

    $this->actingAs($user)
        ->get(route('pwa.install'))
        ->assertRedirect(route('login'));
});

test('the account page links to the pwa install guide', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertSee(route('pwa.install'));
});
