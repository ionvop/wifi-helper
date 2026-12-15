<?php

use App\Enums\AccountStatus;
use App\Models\AdminAuditLog;
use App\Models\User;

function customerSearchFixture(): array
{
    return [
        User::factory()->active()->create([
            'name' => 'Alpha Person',
            'email' => 'alpha@example.com',
            'username' => 'alpha-user',
            'isp_customer_id' => 'ISP-ALPHA',
        ]),
        User::factory()->active()->create([
            'name' => 'Bravo Person',
            'email' => 'bravo@example.com',
            'username' => 'bravo-user',
            'isp_customer_id' => 'ISP-BRAVO',
        ]),
        User::factory()->active()->create([
            'name' => 'Charlie Person',
            'email' => 'charlie@example.com',
            'username' => 'charlie-user',
            'isp_customer_id' => 'ISP-CHARLIE',
        ]),
        User::factory()->suspended()->create([
            'name' => 'Delta Person',
            'email' => 'delta@example.com',
            'username' => 'delta-user',
            'isp_customer_id' => 'ISP-DELTA',
        ]),
    ];
}

test('the customer list excludes administrator accounts', function () {
    $admin = User::factory()->admin()->create(['name' => 'Hidden Admin']);
    $customer = User::factory()->active()->create(['name' => 'Visible Customer']);

    $response = $this->actingAs($admin)->get(route('admin.customers.index'));

    $response->assertOk()->assertSee('Visible Customer');

    $listedIds = $response->viewData('customers')->pluck('id');

    expect($listedIds)->toContain($customer->id)
        ->and($listedIds)->not->toContain($admin->id);
});

test('customer search matches each documented field', function (string $term, string $expected, string $unexpected) {
    $admin = User::factory()->admin()->create();
    customerSearchFixture();

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['q' => $term]))
        ->assertOk()
        ->assertSee($expected)
        ->assertDontSee($unexpected);
})->with([
    'name' => ['Alpha Person', 'Alpha Person', 'Bravo Person'],
    'email' => ['bravo@example.com', 'Bravo Person', 'Alpha Person'],
    'username' => ['charlie-user', 'Charlie Person', 'Alpha Person'],
    'isp customer id' => ['ISP-DELTA', 'Delta Person', 'Alpha Person'],
]);

test('customers can be filtered by status', function () {
    $admin = User::factory()->admin()->create();
    customerSearchFixture();

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['status' => AccountStatus::Suspended->value]))
        ->assertOk()
        ->assertSee('Delta Person')
        ->assertDontSee('Alpha Person');
});

test('an administrator can change a customer status and the change is audited', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();

    $this->actingAs($admin)
        ->patch(route('admin.customers.status', $customer), [
            'status' => AccountStatus::Suspended->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($customer->refresh()->status)->toBe(AccountStatus::Suspended);

    $log = AdminAuditLog::query()->where('action', 'customer.status_changed')->firstOrFail();

    expect($log->auditable_id)->toBe($customer->id)
        ->and($log->changes['status'])->toBe([
            'from' => AccountStatus::Active->value,
            'to' => AccountStatus::Suspended->value,
        ]);
});

test('invalid status values are rejected', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create();

    $this->actingAs($admin)
        ->from(route('admin.customers.index'))
        ->patch(route('admin.customers.status', $customer), ['status' => 'not-a-status'])
        ->assertRedirect(route('admin.customers.index'))
        ->assertSessionHasErrors('status');

    expect($customer->refresh()->status)->toBe(AccountStatus::Active);
});

test('administrator accounts cannot be targeted through customer routes', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.customers.edit', $otherAdmin))
        ->assertNotFound();

    $this->actingAs($admin)
        ->patch(route('admin.customers.status', $otherAdmin), ['status' => AccountStatus::Suspended->value])
        ->assertNotFound();

    expect($otherAdmin->refresh()->status)->toBe(AccountStatus::Active);
});
