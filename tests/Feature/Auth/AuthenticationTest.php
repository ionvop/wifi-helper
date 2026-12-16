<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('renders the login form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Username or email')
        ->assertSee('Password');
});

test('authenticates a customer by username and redirects to the dashboard', function () {
    $user = User::factory()->active()->create([
        'username' => 'demo-customer',
        'password' => Hash::make('password'),
    ]);

    $response = $this->post(route('login'), [
        'identity' => 'demo-customer',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('authenticates a customer by email', function () {
    $user = User::factory()->active()->create([
        'email' => 'customer@example.com',
        'password' => Hash::make('password'),
    ]);

    $this->post(route('login'), [
        'identity' => 'customer@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('authenticates a username case-insensitively', function () {
    $user = User::factory()->active()->create([
        'username' => 'MixedCase-Customer',
        'password' => Hash::make('password'),
    ]);

    $this->post(route('login'), [
        'identity' => 'mixedcase-customer',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('authenticates an email case-insensitively', function () {
    $user = User::factory()->active()->create([
        'email' => 'MixedCase@Example.com',
        'password' => Hash::make('password'),
    ]);

    $this->post(route('login'), [
        'identity' => 'mixedcase@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('username precedence is case-insensitive', function () {
    $user = User::factory()->active()->create([
        'username' => 'Shared@Example.com',
        'password' => Hash::make('password'),
    ]);
    User::factory()->active()->create([
        'email' => 'shared@example.com',
        'password' => Hash::make('different-password'),
    ]);

    $this->post(route('login'), [
        'identity' => 'SHARED@EXAMPLE.COM',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('username identity takes precedence over another users email', function () {
    $user = User::factory()->active()->create([
        'username' => 'shared@example.com',
        'password' => Hash::make('password'),
    ]);
    User::factory()->active()->create([
        'email' => 'shared@example.com',
        'password' => Hash::make('different-password'),
    ]);

    $this->post(route('login'), [
        'identity' => 'shared@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('shows field specific errors for missing credentials', function () {
    $this->from(route('login'))
        ->post(route('login'), [])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['identity', 'password']);
});

test('shows a generic error for invalid credentials', function () {
    $user = User::factory()->active()->create([
        'username' => 'demo-customer',
        'password' => Hash::make('correct-password'),
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'identity' => 'demo-customer',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['identity' => __('auth.failed')]);

    $this->assertGuest();
});

test('does not reveal whether an unknown account exists', function () {
    $this->from(route('login'))
        ->post(route('login'), [
            'identity' => 'missing-customer',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['identity' => __('auth.failed')]);

    $this->assertGuest();
});

test('rejects suspended and inactive accounts with the generic error', function (string $state) {
    $user = User::factory()->{$state}()->create([
        'username' => 'demo-customer',
        'password' => Hash::make('password'),
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'identity' => 'demo-customer',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['identity' => __('auth.failed')]);

    $this->assertGuest();
})->with(['suspended', 'inactive']);

test('logout invalidates the authenticated session', function () {
    $user = User::factory()->active()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('guest html requests to protected pages redirect to login', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('guest json requests to protected pages return 401', function () {
    $this->getJson(route('dashboard'))->assertUnauthorized();
});

test('login is rate limited after repeated failures', function () {
    $payload = [
        'identity' => 'demo-customer',
        'password' => 'wrong-password',
    ];

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson(route('login'), $payload)->assertUnprocessable();
    }

    $this->postJson(route('login'), $payload)->assertStatus(429);
});
