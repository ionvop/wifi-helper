<?php

use App\Models\User;

test('dashboard renders the pwa install prompt for active users', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-pwa-install-modal', false)
        ->assertSee('data-pwa-install-button', false)
        ->assertSee(__('Install Wi-Fi Helper'))
        ->assertSee(__('Install app'));
});

test('login renders the pwa install prompt for guests', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-pwa-install-modal', false)
        ->assertSee('data-pwa-install-button', false);
});

test('other pages do not render the pwa install prompt', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertDontSee('data-pwa-install-modal', false);
});

test('built javascript contains the pwa install prompt logic', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    $bundle = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));

    expect($bundle)->toContain('beforeinstallprompt')
        ->and($bundle)->toContain('pwa-install-prompt-dismissed')
        ->and($bundle)->toContain('data-pwa-install-button')
        ->and($bundle)->toContain('display-mode: standalone');
});
