<?php

use App\Enums\WifiRequestStatus;
use App\Jobs\ApplyWifiConfiguration;
use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\MockGenieAcsClient;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use function Pest\Laravel\freezeTime;

function wifiSettingsPayload(Router $router, array $overrides = []): array
{
    $payload = array_merge([
        'router_id' => $router->id,
        'ssid' => 'New-Home-WiFi',
        'password' => 'VerySecretWifiPassword123!',
        'idempotency_key' => (string) Str::uuid(),
        'confirmed' => '1',
    ], $overrides);

    $payload['password_confirmation'] ??= $payload['password'];

    return $payload;
}

function wifiSettingsUserWithRouter(): array
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    RouterParameterMapping::factory()->create([
        'manufacturer' => $router->manufacturer,
        'model' => $router->model,
        'firmware_version' => $router->firmware_version,
    ]);

    return [$user, $router];
}

function wifiSettingsUserWithMapping(array $restrictions): array
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create();
    RouterParameterMapping::factory()->forDevice($router)->create($restrictions);

    return [$user, $router];
}

test('settings page renders the combined form for an active customer', function () {
    [$user, $router] = wifiSettingsUserWithRouter();

    $this->actingAs($user)
        ->get(route('wifi.settings'))
        ->assertOk()
        ->assertSee('Change your Wi-Fi')
        ->assertSee('New Wi-Fi name')
        ->assertSee('New Wi-Fi password')
        ->assertSee('Confirm new Wi-Fi password')
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('my devices will disconnect')
        ->assertSee((string) $router->id);
});

test('password visibility toggle is client side only', function () {
    [$user, $router] = wifiSettingsUserWithRouter();

    $response = $this->actingAs($user)->get(route('wifi.settings'));

    $response->assertOk()
        ->assertSee('x-data="{ showPassword: false }"', false)
        ->assertSee('x-on:click="showPassword = ! showPassword"', false)
        ->assertSee('x-show="! showPassword"', false)
        ->assertSee('x-show="showPassword"', false)
        ->assertSee('btn btn-ghost btn-sm btn-circle absolute', false)
        ->assertSee('/livewire-', false)
        ->assertDontSee('wire:click="togglePassword"', false);
});

test('valid submission creates a pending request and dispatches the job', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $payload = wifiSettingsPayload($router);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), $payload)
        ->assertRedirect(route('wifi.requests.status'))
        ->assertSessionHas('status', __('We received your request. We will update your Wi-Fi shortly.'));

    $request = WifiChangeRequest::sole();

    expect($request->user_id)->toBe($user->id)
        ->and($request->router_id)->toBe($router->id)
        ->and($request->requested_ssid)->toBe('New-Home-WiFi')
        ->and($request->status)->toBe(WifiRequestStatus::Pending)
        ->and($request->idempotency_key)->toBe($payload['idempotency_key'])
        ->and($request->submitted_at)->not->toBeNull();

    Bus::assertDispatched(ApplyWifiConfiguration::class, function (ApplyWifiConfiguration $job) use ($request): bool {
        return $job->wifiChangeRequestId === $request->id
            && $job->afterCommit === true;
    });
});

test('invalid ssid and password return field specific errors', function (string $field, mixed $value) {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, [$field => $value]))
        ->assertSessionHasErrors([$field]);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
})->with([
    'ssid' => ['ssid', 'invalid@ssid'],
    'password' => ['password', 'short'],
]);

test('password confirmation must match the new password', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, [
            'password_confirmation' => 'DifferentPassword123!',
        ]))
        ->assertSessionHasErrors(['password_confirmation']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('confirmation is required before final submission', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $payload = wifiSettingsPayload($router);
    unset($payload['confirmed']);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), $payload)
        ->assertSessionHasErrors(['confirmed']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('duplicate active submission for the same router customer and ssid is rejected', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    freezeTime();
    WifiChangeRequest::factory()->recycle($user, $router)->pending()->create([
        'requested_ssid' => 'New-Home-WiFi',
        'created_at' => now()->subMinutes(15),
    ]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertSessionHasErrors(['ssid']);

    expect(WifiChangeRequest::count())->toBe(1);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('sixth wifi submission within sixty minutes is rejected', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        WifiChangeRequest::factory()->recycle($user, $router)->create([
            'submitted_at' => now()->subMinutes(50),
        ]);
    }

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertSessionHasErrors(['ssid' => 'Too many Wi-Fi change requests. Please try again later.']);

    expect(WifiChangeRequest::count())->toBe(5);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('wifi submission cooldown expires after ten minutes', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    WifiChangeRequest::factory()->recycle($user, $router)->create([
        'submitted_at' => now()->subMinutes(10),
    ]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertRedirect(route('wifi.requests.status'));

    expect(WifiChangeRequest::count())->toBe(2);
    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('wifi submission cooldown rejects a request before ten minutes', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    WifiChangeRequest::factory()->recycle($user, $router)->create([
        'submitted_at' => now()->subMinutes(9)->subSeconds(59),
    ]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertSessionHasErrors(['ssid' => 'Please wait before submitting another Wi-Fi change.']);

    expect(WifiChangeRequest::count())->toBe(1);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('unsubmitted request within the cooldown window blocks a new submission', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    WifiChangeRequest::factory()->recycle($user, $router)->pending()->create([
        'created_at' => now()->subMinutes(5),
    ]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertSessionHasErrors(['ssid' => 'Please wait before submitting another Wi-Fi change.']);

    expect(WifiChangeRequest::count())->toBe(1);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('unsubmitted request outside the cooldown window does not block a submission', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    WifiChangeRequest::factory()->recycle($user, $router)->pending()->create([
        'created_at' => now()->subMinutes(15),
    ]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertRedirect(route('wifi.requests.status'));

    expect(WifiChangeRequest::count())->toBe(2);
    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('wifi submission limits are isolated per customer', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    [, $otherRouter] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        WifiChangeRequest::factory()->for($otherRouter->user)->for($otherRouter)->create([
            'submitted_at' => now()->subMinutes(5),
        ]);
    }

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertRedirect(route('wifi.requests.status'));

    expect(WifiChangeRequest::where('user_id', $user->id)->count())->toBe(1);
    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('unsubmitted requests from another customer do not consume the rate limit', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    [, $otherRouter] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    freezeTime();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        WifiChangeRequest::factory()->for($otherRouter->user)->for($otherRouter)->pending()->create([
            'created_at' => now()->subMinutes(5),
        ]);
    }

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertRedirect(route('wifi.requests.status'));

    expect(WifiChangeRequest::where('user_id', $user->id)->count())->toBe(1);
    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('duplicate idempotency key is rejected', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    $key = (string) Str::uuid();
    freezeTime();
    WifiChangeRequest::factory()->recycle($user, $router)->create([
        'idempotency_key' => $key,
        'submitted_at' => now()->subMinutes(15),
    ]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, ['idempotency_key' => $key]))
        ->assertSessionHasErrors(['idempotency_key']);

    expect(WifiChangeRequest::count())->toBe(1);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('idempotency keys are isolated per customer', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    [, $otherRouter] = wifiSettingsUserWithRouter();
    $key = (string) Str::uuid();
    WifiChangeRequest::factory()->recycle($otherRouter->user, $otherRouter)->create([
        'idempotency_key' => $key,
    ]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, ['idempotency_key' => $key]))
        ->assertRedirect(route('wifi.requests.status'));

    expect(WifiChangeRequest::where('user_id', $user->id)->count())->toBe(1);
    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('submission for another customers router returns a validation error', function () {
    [$user] = wifiSettingsUserWithRouter();
    [, $otherRouter] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($otherRouter))
        ->assertSessionHasErrors(['router_id' => 'The selected router is not available.']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('submission is rejected when the router has no enabled mapping', function () {
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create([
        'manufacturer' => 'UnsupportedBrand',
        'model' => 'UNKNOWN',
    ]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router))
        ->assertSessionHasErrors(['router_id']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('password is absent from response html json logs and database', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    $password = 'NeverEchoThisPassword123!';
    Bus::fake([ApplyWifiConfiguration::class]);
    Log::shouldReceive('info')->never();

    $getResponse = $this->actingAs($user)->get(route('wifi.settings'));
    $postResponse = $this->actingAs($user)->post(route('wifi.settings.store'), wifiSettingsPayload($router, [
        'password' => $password,
    ]));
    $jsonResponse = $this->actingAs($user)->postJson(route('wifi.settings.store'), wifiSettingsPayload($router, [
        'password' => $password,
    ]));

    expect($getResponse->getContent())->not->toContain($password)
        ->and($postResponse->getContent())->not->toContain($password)
        ->and($jsonResponse->getContent())->not->toContain($password)
        ->and(DB::table('wifi_change_requests')->get()->toArray())->not->toContain($password)
        ->and(DB::table('jobs')->get()->toArray())->not->toContain($password)
        ->and(Schema::getColumnListing('wifi_change_requests'))->not->toContain('password')
        ->and(Schema::getColumnListing('wifi_change_requests'))->toContain('wifi_password_encrypted');
});

test('end to end mock submission reaches verified success', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    $password = 'EndToEndPassword123!';
    $client = (new MockGenieAcsClient)->withTaskStatus('done');
    $this->app->instance(GenieAcsClient::class, $client);
    Log::spy();

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, [
            'ssid' => 'Verified-WiFi',
            'password' => $password,
        ]))
        ->assertRedirect(route('wifi.requests.status'));

    $request = WifiChangeRequest::latestFirst()->firstOrFail();
    expect($request->status)->toBe(WifiRequestStatus::Successful)
        ->and($request->requested_ssid)->toBe('Verified-WiFi')
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->wifi_password_encrypted)->toBeNull();

    $database = DB::table('wifi_change_requests')->first();
    expect(json_encode($database))->not->toContain($password);
    Log::shouldNotHaveReceived('error');
});

test('password toggle starts hidden and toggles without storing a password', function () {
    [$user] = wifiSettingsUserWithRouter();

    $this->actingAs($user)
        ->get(route('wifi.settings'))
        ->assertOk()
        ->assertSeeHtml('type="password"')
        ->assertSeeHtml('x-data="{ showPassword: false }"')
        ->assertDontSeeHtml('VerySecretWifiPassword123!');
});

test('built frontend assets do not contain submitted wifi passwords', function () {
    $password = 'NeverShipThisPassword123!';
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, ['password' => $password]))
        ->assertRedirect(route('wifi.requests.status'));

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    $bundle = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));

    expect($bundle)->not->toContain($password);
});

test('a mapping with a higher ssid minimum rejects shorter ssids', function () {
    [$user, $router] = wifiSettingsUserWithMapping(['ssid_min_length' => 5]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, ['ssid' => 'Four']))
        ->assertSessionHasErrors(['ssid']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('a mapping with a lower ssid maximum rejects longer ssids', function () {
    [$user, $router] = wifiSettingsUserWithMapping(['ssid_max_length' => 8]);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, ['ssid' => 'TooLongSSID']))
        ->assertSessionHasErrors(['ssid']);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
});

test('a mapping enforces password length and optional patterns', function (array $restrictions, array $overrides, string $field) {
    [$user, $router] = wifiSettingsUserWithMapping($restrictions);
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, $overrides))
        ->assertSessionHasErrors([$field]);

    expect(WifiChangeRequest::count())->toBe(0);
    Bus::assertNotDispatched(ApplyWifiConfiguration::class);
})->with([
    'password min' => [['password_min_length' => 12], ['password' => 'ShortPass1!'], 'password'],
    'password max' => [['password_max_length' => 10], ['password' => 'LongPassword123!'], 'password'],
    'ssid pattern' => [['ssid_pattern' => '/^[A-Z]+$/'], ['ssid' => 'lowercase'], 'ssid'],
    'password pattern' => [['password_pattern' => '/^[A-Za-z]+$/'], ['password' => 'Password123!'], 'password'],
]);

test('default mappings accept a one character ssid and eight character password', function () {
    [$user, $router] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);

    $this->actingAs($user)
        ->post(route('wifi.settings.store'), wifiSettingsPayload($router, [
            'ssid' => 'A',
            'password' => '12345678',
        ]))
        ->assertRedirect(route('wifi.requests.status'));

    Bus::assertDispatched(ApplyWifiConfiguration::class);
});

test('wifi settings submission is rate limited at the route level', function () {
    [$user] = wifiSettingsUserWithRouter();
    Bus::fake([ApplyWifiConfiguration::class]);
    $this->actingAs($user);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->post(route('wifi.settings.store'), [])->assertSessionHasErrors();
    }

    $this->post(route('wifi.settings.store'), [])->assertStatus(429);
});
