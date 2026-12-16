<?php

use App\Models\User;

test('the account page shows the authenticated customers name and customer number', function () {
    $user = User::factory()->active()->create([
        'name' => 'Account Customer',
        'isp_customer_id' => 'ISP-ACCOUNT-001',
    ]);
    User::factory()->active()->create([
        'name' => 'Other Customer',
        'isp_customer_id' => 'ISP-OTHER-002',
    ]);

    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertSee('My account')
        ->assertSee('Account Customer')
        ->assertSee('ISP-ACCOUNT-001')
        ->assertDontSee('Other Customer')
        ->assertDontSee('ISP-OTHER-002')
        ->assertDontSee('placeholder')
        ->assertDontSee('will be available in a later phase');
});

test('guests cannot access the account page', function () {
    $this->get(route('account.show'))
        ->assertRedirect(route('login'));
});
