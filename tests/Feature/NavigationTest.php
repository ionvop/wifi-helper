<?php

use App\Models\User;

test('authenticated pages render the collapsible navigation drawer', function () {
    $user = User::factory()->active()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('lg:drawer-open', false)
        ->assertSee('id="main-navigation-drawer"', false)
        ->assertSee('drawer-toggle', false)
        ->assertSee('drawer-button', false)
        ->assertSee('drawer-side', false)
        ->assertSee('drawer-overlay', false)
        ->assertSee('aria-label="'.__('Main navigation').'"', false)
        ->assertSee('menu-active', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee(__('Dashboard'))
        ->assertSee(__('Wi-Fi settings'))
        ->assertSee(__('Request status'))
        ->assertSee(__('History'))
        ->assertSee(__('Account'))
        ->assertSee(__('PWA install guide'));
});

test('guests do not see the navigation drawer', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('main-navigation-drawer')
        ->assertDontSee('drawer-side');
});
