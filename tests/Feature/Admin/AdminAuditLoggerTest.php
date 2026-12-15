<?php

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\AdminAuditLogger;

test('it records an audit entry and redacts secrets at any depth', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $log = app(AdminAuditLogger::class)->record($admin, 'customer.updated', $target, [
        'name' => ['from' => 'Old Name', 'to' => 'New Name'],
        'password' => 'super-secret-password',
        'nested' => [
            'wifi_password_encrypted' => 'cipher-text-value',
            'note' => 'safe value',
        ],
    ]);

    $stored = AdminAuditLog::query()->firstOrFail();

    expect($log->exists)->toBeTrue()
        ->and($stored->admin_user_id)->toBe($admin->id)
        ->and($stored->action)->toBe('customer.updated')
        ->and($stored->auditable_type)->toBe($target->getMorphClass())
        ->and($stored->auditable_id)->toBe($target->id)
        ->and($stored->changes['name'])->toBe(['from' => 'Old Name', 'to' => 'New Name'])
        ->and($stored->changes['password'])->toBe('[redacted]')
        ->and($stored->changes['nested']['wifi_password_encrypted'])->toBe('[redacted]')
        ->and($stored->changes['nested']['note'])->toBe('safe value');

    $encoded = json_encode($stored->changes, JSON_THROW_ON_ERROR);

    expect($encoded)->not->toContain('super-secret-password')
        ->and($encoded)->not->toContain('cipher-text-value');
});

test('the logger works without an HTTP request', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $log = app(AdminAuditLogger::class)->record($admin, 'customer.updated', $target, [
        'name' => 'New Name',
    ]);

    expect($log->ip_address)->toBeNull()
        ->and($log->created_at)->not->toBeNull();
});
