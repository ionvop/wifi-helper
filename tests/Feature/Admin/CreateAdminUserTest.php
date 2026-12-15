<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the command creates an active administrator', function () {
    $this->artisan('admin:create', [
        '--name' => 'Admin User',
        '--email' => 'admin@example.com',
        '--username' => 'admin-user',
        '--password' => 'password123',
    ])->assertSuccessful();

    $admin = User::query()->where('username', 'admin-user')->firstOrFail();

    expect($admin->name)->toBe('Admin User')
        ->and($admin->email)->toBe('admin@example.com')
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->status)->toBe(AccountStatus::Active)
        ->and($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('password123', $admin->password))->toBeTrue();
});

test('the command prompts for missing options', function () {
    $this->artisan('admin:create')
        ->expectsQuestion('Name', 'Prompted Admin')
        ->expectsQuestion('Email address', 'prompted@example.com')
        ->expectsQuestion('Username', 'prompted-admin')
        ->expectsQuestion('Password', 'password123')
        ->assertSuccessful();

    expect(User::query()->where('username', 'prompted-admin')->exists())->toBeTrue();
});

test('duplicate emails and usernames are rejected', function () {
    User::factory()->create([
        'email' => 'taken@example.com',
        'username' => 'taken-user',
    ]);

    $this->artisan('admin:create', [
        '--name' => 'Duplicate Admin',
        '--email' => 'taken@example.com',
        '--username' => 'taken-user',
        '--password' => 'password123',
    ])->assertFailed();

    expect(User::query()->where('email', 'taken@example.com')->count())->toBe(1);
});
