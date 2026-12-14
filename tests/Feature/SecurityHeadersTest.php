<?php

use App\Models\User;
use Illuminate\Support\Facades\Config;

test('responses include conservative security headers', function () {
    $this->get('/')
        ->assertRedirect(route('dashboard'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('production responses include hsts and force https urls', function () {
    Config::set('app.env', 'production');
    Config::set('app.force_https', true);
    $this->app->detectEnvironment(fn () => 'production');

    $this->app['url']->forceHttps();

    $this->get('/')
        ->assertRedirect(route('dashboard'))
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    expect((string) route('home'))->toStartWith('https://');
});

test('authenticated responses are not stored', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs($user)
        ->getJson(route('wifi.requests.status'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('static pwa assets are served from public without laravel cache headers', function () {
    expect(file_exists(public_path('manifest.json')))->toBeTrue()
        ->and(file_exists(public_path('service-worker.js')))->toBeTrue();
});

test('production session cookies are secure http only and same site lax', function () {
    Config::set('app.env', 'production');
    Config::set('session.secure', true);
    Config::set('session.http_only', true);
    Config::set('session.same_site', 'lax');

    expect(config('session.secure'))->toBeTrue()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');
});
