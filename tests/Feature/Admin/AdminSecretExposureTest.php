<?php

use App\Models\AdminAuditLog;
use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('no administrator page exposes passwords or GenieACS credentials', function () {
    config(['genieacs.password' => 'genieacs-secret-credential']);

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->active()->create([
        'password' => 'customer-login-password',
    ]);
    $router = Router::factory()->for($customer)->create();
    $mapping = RouterParameterMapping::factory()->create();

    $wifiRequest = WifiChangeRequest::factory()->recycle($customer, $router)->failed()->create([
        'requested_ssid' => 'Exposure-SSID',
        'genieacs_task_id' => 'task-exposure-1',
    ]);

    $wifiRequest->forceFill([
        'wifi_password_encrypted' => 'super-secret-password',
        'wifi_password_expires_at' => now()->addMinutes(2),
    ])->save();

    AdminAuditLog::create([
        'admin_user_id' => $admin->id,
        'action' => 'test.action',
        'auditable_type' => $customer->getMorphClass(),
        'auditable_id' => $customer->id,
        'changes' => ['note' => 'safe value'],
        'created_at' => now(),
    ]);

    $urls = [
        route('admin.dashboard'),
        route('admin.customers.index'),
        route('admin.customers.edit', $customer),
        route('admin.routers.index'),
        route('admin.routers.edit', $router),
        route('admin.mappings.index'),
        route('admin.mappings.edit', $mapping),
        route('admin.requests.index'),
        route('admin.requests.show', $wifiRequest),
        route('admin.audit-logs.index'),
    ];

    foreach ($urls as $url) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertDontSee('super-secret-password')
            ->assertDontSee('genieacs-secret-credential')
            ->assertDontSee('customer-login-password')
            ->assertDontSee('wifi_password_encrypted')
            ->assertDontSee('wifi_password_expires_at');
    }
});
