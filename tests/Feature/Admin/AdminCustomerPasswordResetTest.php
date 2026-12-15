<?php

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('an administrator can reset a customer password without exposing it', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create(['password' => 'old-password']);

    $this->actingAs($admin)
        ->patch(route('admin.customers.password', $customer), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect(route('admin.customers.edit', $customer))
        ->assertSessionHas('status')
        ->assertDontSee('new-password-123');

    expect(Hash::check('new-password-123', $customer->refresh()->password))->toBeTrue();

    $log = AdminAuditLog::query()->where('action', 'customer.password_reset')->firstOrFail();
    $encoded = json_encode($log->changes, JSON_THROW_ON_ERROR);

    expect($log->auditable_id)->toBe($customer->id)
        ->and($encoded)->not->toContain('new-password-123')
        ->and($encoded)->not->toContain('password');
});

test('password reset validates length and confirmation', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();

    $this->actingAs($admin)
        ->from(route('admin.customers.edit', $customer))
        ->patch(route('admin.customers.password', $customer), [
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertRedirect(route('admin.customers.edit', $customer))
        ->assertSessionHasErrors('password');

    $this->actingAs($admin)
        ->from(route('admin.customers.edit', $customer))
        ->patch(route('admin.customers.password', $customer), [
            'password' => 'password123',
            'password_confirmation' => 'different-password',
        ])
        ->assertRedirect(route('admin.customers.edit', $customer))
        ->assertSessionHasErrors('password');
});

test('administrator accounts cannot have their password reset through customer routes', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.customers.password', $otherAdmin), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertNotFound();

    expect(Hash::check('new-password-123', $otherAdmin->refresh()->password))->toBeFalse();
});
