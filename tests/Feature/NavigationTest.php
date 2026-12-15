<?php

use App\Models\User;

test('authenticated pages render the desktop navigation and mobile dock', function () {
    $user = User::factory()->active()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('aria-label="'.__('Main navigation').'"', false)
        ->assertSee('hidden lg:block', false)
        ->assertSee('dock dock-sm lg:hidden', false)
        ->assertSee('dock-active', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee(__('Home'))
        ->assertSee(__('Change Wi-Fi'))
        ->assertSee(__('Previous changes'))
        ->assertSee(__('My account'))
        ->assertDontSee(__('PWA install guide'));
});

test('guests do not see the authenticated navigation', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('aria-label="'.__('Main navigation').'"', false)
        ->assertDontSee('dock dock-sm lg:hidden', false);
});
