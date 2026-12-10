<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

function pwaManifestResponse(): TestResponse
{
    $response = test()->get('/manifest.json');
    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/json');

    return $response;
}

function pwaManifest(): array
{
    return json_decode(pwaManifestResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
}

test('manifest returns valid json with required fields', function () {
    $manifest = pwaManifest();

    expect($manifest['name'])->toBe('ISP Wi-Fi Helper')
        ->and($manifest['short_name'])->toBe('Wi-Fi Helper')
        ->and($manifest['start_url'])->toBe('/dashboard')
        ->and($manifest['scope'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['theme_color'])->toBe('#0f172a')
        ->and($manifest['background_color'])->toBe('#ffffff')
        ->and($manifest['icons'])->toBeArray();
});

test('manifest icons are reachable and have valid dimensions', function (string $path, int $size) {
    $manifest = pwaManifest();

    expect(array_column($manifest['icons'], 'src'))->toContain($path);

    $this->get($path)->assertOk();

    $dimensions = getimagesize(public_path(ltrim($path, '/')));

    expect($dimensions)->not->toBeFalse()
        ->and($dimensions[0])->toBe($size)
        ->and($dimensions[1])->toBe($size)
        ->and($dimensions['mime'])->toBe('image/png');
})->with([
    '/icons/icon-192.png' => ['/icons/icon-192.png', 192],
    '/icons/icon-512.png' => ['/icons/icon-512.png', 512],
]);

test('service worker is served from the root scope', function () {
    $response = $this->get('/service-worker.js');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/javascript')
        ->assertHeader('Service-Worker-Allowed', '/');

    expect($response->getContent())->toContain("self.addEventListener('install'")
        ->and($response->getContent())->toContain("self.addEventListener('fetch'");
});

test('offline page is reachable and contains a clear message', function () {
    $this->get('/offline.html')
        ->assertOk()
        ->assertSee('You are offline')
        ->assertSee('Wi-Fi changes cannot be submitted while offline');
});

test('service worker caches only static assets', function () {
    $script = $this->get('/service-worker.js')->getContent();

    expect($script)->toContain("'/offline.html'")
        ->and($script)->toContain("'/icons/icon-192.png'")
        ->and($script)->toContain("'/icons/icon-512.png'")
        ->and($script)->toContain('build\/assets\/');

    expect($script)->not->toContain("'/dashboard'")
        ->and($script)->not->toContain("'/wifi/settings'")
        ->and($script)->not->toContain("'/account'")
        ->and($script)->not->toContain("'/routers/")
        ->and($script)->not->toContain("'/pwa/install'")
        ->and($script)->not->toContain('application/json');
});

test('built javascript registers the service worker', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    $bundle = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));

    expect($bundle)->toContain('/service-worker.js')
        ->and($bundle)->toContain('pwa:update-available')
        ->and($bundle)->toContain('data-block-offline');
});

test('install guide requires an active account', function () {
    $this->get(route('pwa.install'))
        ->assertRedirect(route('login'));

    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('pwa.install'))
        ->assertRedirect(route('login'));
});

test('install guide shows platform specific instructions', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->get(route('pwa.install'))
        ->assertOk()
        ->assertSee('Android and Chrome')
        ->assertSee('Add to Home Screen')
        ->assertSee('Desktop browsers')
        ->assertSee('rel="manifest"', false);
});
