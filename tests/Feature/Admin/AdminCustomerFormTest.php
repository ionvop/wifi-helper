<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function customerPayload(array $overrides = []): array
{
    return [
        'name' => 'New Customer',
        'email' => 'new-customer@example.com',
        'username' => 'new-customer',
        'isp_customer_id' => 'ISP-NEW-1',
        'status' => AccountStatus::Active->value,
        'password' => 'password123',
        'password_confirmation' => 'password123',
        ...$overrides,
    ];
}

test('an administrator can create a customer account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.customers.store'), customerPayload())
        ->assertRedirect();

    $customer = User::query()->where('username', 'new-customer')->firstOrFail();

    expect($customer->role)->toBe(UserRole::Customer)
        ->and($customer->status)->toBe(AccountStatus::Active)
        ->and(Hash::check('password123', $customer->password))->toBeTrue();

    $log = AdminAuditLog::query()->where('action', 'customer.created')->firstOrFail();
    $encoded = json_encode($log->changes, JSON_THROW_ON_ERROR);

    expect($log->auditable_id)->toBe($customer->id)
        ->and($encoded)->not->toContain('password123')
        ->and($encoded)->not->toContain('password');
});

test('an administrator can update customer profile details', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
        'username' => 'old-user',
        'isp_customer_id' => 'ISP-OLD',
        'password' => 'original-password',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.customers.update', $customer), [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'username' => 'new-user',
            'isp_customer_id' => 'ISP-NEW',
            'status' => AccountStatus::Suspended->value,
        ])
        ->assertRedirect(route('admin.customers.edit', $customer));

    $fresh = $customer->refresh();

    expect($fresh->name)->toBe('New Name')
        ->and($fresh->email)->toBe('new@example.com')
        ->and($fresh->username)->toBe('new-user')
        ->and($fresh->isp_customer_id)->toBe('ISP-NEW')
        ->and($fresh->status)->toBe(AccountStatus::Suspended)
        ->and(Hash::check('original-password', $fresh->password))->toBeTrue();

    $log = AdminAuditLog::query()->where('action', 'customer.updated')->firstOrFail();

    expect($log->changes['name'])->toBe(['from' => 'Old Name', 'to' => 'New Name'])
        ->and($log->changes['status'])->toBe([
            'from' => AccountStatus::Active->value,
            'to' => AccountStatus::Suspended->value,
        ]);
});

test('customer creation validates required fields, uniqueness, and password rules', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create([
        'email' => 'taken@example.com',
        'username' => 'taken-user',
        'isp_customer_id' => 'ISP-TAKEN',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), [])
        ->assertRedirect(route('admin.customers.create'))
        ->assertSessionHasErrors(['name', 'email', 'username', 'isp_customer_id', 'status', 'password']);

    $this->actingAs($admin)
        ->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), customerPayload([
            'email' => 'taken@example.com',
            'username' => 'taken-user',
            'isp_customer_id' => 'ISP-TAKEN',
        ]))
        ->assertRedirect(route('admin.customers.create'))
        ->assertSessionHasErrors(['email', 'username', 'isp_customer_id']);

    $this->actingAs($admin)
        ->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), customerPayload([
            'email' => 'bad-username@example.com',
            'username' => 'bad username!',
            'isp_customer_id' => 'ISP-BAD-USER',
        ]))
        ->assertRedirect(route('admin.customers.create'))
        ->assertSessionHasErrors('username');

    $this->actingAs($admin)
        ->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), customerPayload([
            'email' => 'short@example.com',
            'username' => 'short-user',
            'isp_customer_id' => 'ISP-SHORT',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))
        ->assertRedirect(route('admin.customers.create'))
        ->assertSessionHasErrors('password');

    $this->actingAs($admin)
        ->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), customerPayload([
            'email' => 'mismatch@example.com',
            'username' => 'mismatch-user',
            'isp_customer_id' => 'ISP-MISMATCH',
            'password_confirmation' => 'different-password',
        ]))
        ->assertRedirect(route('admin.customers.create'))
        ->assertSessionHasErrors('password');
});

test('customer updates ignore the current record in uniqueness rules', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create([
        'email' => 'same@example.com',
        'username' => 'same-user',
        'isp_customer_id' => 'ISP-SAME',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.customers.update', $customer), [
            'name' => 'Same Customer',
            'email' => 'same@example.com',
            'username' => 'same-user',
            'isp_customer_id' => 'ISP-SAME',
            'status' => AccountStatus::Active->value,
        ])
        ->assertRedirect(route('admin.customers.edit', $customer))
        ->assertSessionHasNoErrors();
});

test('the customer create and edit forms render', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();

    $this->actingAs($admin)
        ->get(route('admin.customers.create'))
        ->assertOk()
        ->assertSee('Create customer');

    $this->actingAs($admin)
        ->get(route('admin.customers.edit', $customer))
        ->assertOk()
        ->assertSee('Edit customer')
        ->assertSee('Reset password');
});

test('administrator accounts cannot be edited through customer routes', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.customers.edit', $otherAdmin))
        ->assertNotFound();

    $this->actingAs($admin)
        ->patch(route('admin.customers.update', $otherAdmin), [
            'name' => 'Renamed Admin',
            'email' => $otherAdmin->email,
            'username' => $otherAdmin->username,
            'isp_customer_id' => $otherAdmin->isp_customer_id,
            'status' => AccountStatus::Active->value,
        ])
        ->assertNotFound();

    expect($otherAdmin->refresh()->name)->not->toBe('Renamed Admin');
});
