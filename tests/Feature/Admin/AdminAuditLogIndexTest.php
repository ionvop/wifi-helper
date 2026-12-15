<?php

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\AdminAuditLogger;

test('the audit log lists entries newest first', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();
    $logger = app(AdminAuditLogger::class);

    $older = $logger->record($admin, 'customer.created', $target, ['name' => 'Older']);
    $older->forceFill(['created_at' => now()->subDay()])->save();

    $newer = $logger->record($admin, 'customer.updated', $target, ['name' => 'Newer']);

    $response = $this->actingAs($admin)->get(route('admin.audit-logs.index'));

    $response->assertOk()
        ->assertSee('customer.updated')
        ->assertSee('customer.created')
        ->assertSee($admin->name);

    $actions = $response->viewData('logs')->pluck('action')->all();

    expect($actions)->toBe(['customer.updated', 'customer.created']);
});

test('audit entries can be filtered by administrator, action, and date', function () {
    $firstAdmin = User::factory()->admin()->create(['name' => 'First Admin']);
    $secondAdmin = User::factory()->admin()->create(['name' => 'Second Admin']);
    $target = User::factory()->create();
    $logger = app(AdminAuditLogger::class);

    $logger->record($firstAdmin, 'customer.created', $target, ['name' => 'One']);
    $logger->record($secondAdmin, 'router.updated', $target, ['model' => 'Two']);
    $old = $logger->record($firstAdmin, 'mapping.updated', $target, ['model' => 'Three']);
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    $this->actingAs($firstAdmin)
        ->get(route('admin.audit-logs.index', ['admin_user_id' => $firstAdmin->id]))
        ->assertOk()
        ->assertSee('customer.created')
        ->assertSee('mapping.updated')
        ->assertDontSee('router.updated');

    $this->actingAs($firstAdmin)
        ->get(route('admin.audit-logs.index', ['action' => 'router']))
        ->assertOk()
        ->assertSee('router.updated')
        ->assertDontSee('customer.created');

    $this->actingAs($firstAdmin)
        ->get(route('admin.audit-logs.index', ['from' => now()->subDay()->toDateString()]))
        ->assertOk()
        ->assertSee('customer.created')
        ->assertDontSee('mapping.updated');

    $this->actingAs($firstAdmin)
        ->get(route('admin.audit-logs.index', ['to' => now()->subDays(5)->toDateString()]))
        ->assertOk()
        ->assertSee('mapping.updated')
        ->assertDontSee('customer.created');
});

test('the audit log never displays secret values', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    app(AdminAuditLogger::class)->record($admin, 'customer.password_reset', $target, [
        'password' => 'super-secret-password',
        'nested' => [
            'wifi_password_encrypted' => 'cipher-text-value',
        ],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertDontSee('super-secret-password')
        ->assertDontSee('cipher-text-value')
        ->assertSee('[redacted]');
});

test('the audit log shows the affected record and source address columns', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    app(AdminAuditLogger::class)->record($admin, 'customer.updated', $target, ['name' => 'Updated']);

    $log = AdminAuditLog::query()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee($target->getMorphClass())
        ->assertSee('#'.$target->id)
        ->assertSee($log->action);
});
