<?php

function pwaManifest(): array
{
    $contents = file_get_contents(public_path('manifest.json'));

    expect($contents)->not->toBeFalse();

    return json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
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

    expect(file_exists(public_path(ltrim($path, '/'))))->toBeTrue();

    $dimensions = getimagesize(public_path(ltrim($path, '/')));

    expect($dimensions)->not->toBeFalse()
        ->and($dimensions[0])->toBe($size)
        ->and($dimensions[1])->toBe($size)
        ->and($dimensions['mime'])->toBe('image/png');
})->with([
    '/icons/icon-192.png' => ['/icons/icon-192.png', 192],
    '/icons/icon-512.png' => ['/icons/icon-512.png', 512],
    '/icons/icon-192-maskable.png' => ['/icons/icon-192-maskable.png', 192],
    '/icons/icon-512-maskable.png' => ['/icons/icon-512-maskable.png', 512],
]);

test('manifest separates any and maskable icon purposes', function () {
    $icons = collect(pwaManifest()['icons']);

    expect($icons->where('purpose', 'any')->pluck('src')->all())
        ->toContain('/icons/icon-192.png', '/icons/icon-512.png')
        ->and($icons->where('purpose', 'maskable')->pluck('src')->all())
        ->toContain('/icons/icon-192-maskable.png', '/icons/icon-512-maskable.png');
});

test('maskable icons have an opaque background for safe-zone padding', function (string $path) {
    $contents = file_get_contents(public_path(ltrim($path, '/')));

    expect($contents)->not->toBeFalse()
        ->and(ord($contents[25]))->toBe(2);
})->with([
    '/icons/icon-192-maskable.png',
    '/icons/icon-512-maskable.png',
]);

test('service worker is present at the root scope', function () {
    $script = file_get_contents(public_path('service-worker.js'));

    expect($script)->not->toBeFalse()
        ->and($script)->toContain("self.addEventListener('install'")
        ->and($script)->toContain("self.addEventListener('fetch'");
});

test('offline page is present and contains a clear message', function () {
    $offlinePage = file_get_contents(public_path('offline.html'));

    expect($offlinePage)->not->toBeFalse()
        ->and($offlinePage)->toContain('You are offline')
        ->and($offlinePage)->toContain('Wi-Fi changes cannot be submitted while offline');
});

test('service worker caches only static assets', function () {
    $script = file_get_contents(public_path('service-worker.js'));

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

test('service worker excludes administrator pages', function () {
    $script = file_get_contents(public_path('service-worker.js'));

    expect($script)->not->toBeFalse()
        ->and($script)->toContain("url.pathname === '/admin'")
        ->and($script)->toContain("url.pathname.startsWith('/admin/')")
        ->and($script)->toContain('wifi-helper-static-v2');
});

test('built javascript registers the service worker', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    $bundle = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));

    expect($bundle)->toContain('/service-worker.js')
        ->and($bundle)->toContain('pwa:update-available')
        ->and($bundle)->toContain('data-block-offline');
});
