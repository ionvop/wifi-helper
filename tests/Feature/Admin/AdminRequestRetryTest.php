<?php

use App\Enums\WifiRequestStatus;
use App\Jobs\MonitorGenieAcsTask;
use App\Models\AdminAuditLog;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Support\Facades\Queue;

function adminRetryRequest(string $state = 'failed', array $attributes = []): WifiChangeRequest
{
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();

    return WifiChangeRequest::factory()
        ->recycle($customer, $router)
        ->{$state}()
        ->create([
            'genieacs_task_id' => 'task-admin-retry',
            ...$attributes,
        ]);
}

test('an administrator can retry a failed request with a task id', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $request = adminRetryRequest();

    $this->actingAs($admin)
        ->post(route('admin.requests.retry', $request))
        ->assertRedirect(route('admin.requests.show', $request))
        ->assertSessionHas('status');

    $fresh = $request->refresh();

    expect($fresh->status)->toBe(WifiRequestStatus::Processing)
        ->and($fresh->admin_retry_count)->toBe(1)
        ->and($fresh->attempts)->toBe(0)
        ->and($fresh->completed_at)->toBeNull();

    Queue::assertPushed(MonitorGenieAcsTask::class, fn (MonitorGenieAcsTask $job): bool => $job->wifiChangeRequestId === $request->id);

    $this->assertDatabaseHas('admin_audit_logs', [
        'admin_user_id' => $admin->id,
        'action' => 'wifi_request.retried',
        'auditable_type' => $request->getMorphClass(),
        'auditable_id' => $request->id,
    ]);
});

test('retry is rejected when the request has no task id', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $request = adminRetryRequest('failed', ['genieacs_task_id' => null]);

    $this->actingAs($admin)
        ->post(route('admin.requests.retry', $request))
        ->assertRedirect(route('admin.requests.show', $request))
        ->assertSessionHas('error');

    expect($request->refresh()->status)->toBe(WifiRequestStatus::Failed);

    Queue::assertNothingPushed();

    $log = AdminAuditLog::query()
        ->where('action', 'wifi_request.retry_rejected')
        ->firstOrFail();

    expect($log->changes['reason'])->toBe('missing_task_id');
});

test('retry is rejected after the administrator retry cap', function () {
    Queue::fake();
    config(['genieacs.admin_retry_limit' => 1]);

    $admin = User::factory()->admin()->create();
    $request = adminRetryRequest('failed', ['admin_retry_count' => 1]);

    $this->actingAs($admin)
        ->post(route('admin.requests.retry', $request))
        ->assertRedirect(route('admin.requests.show', $request))
        ->assertSessionHas('error');

    expect($request->refresh()->status)->toBe(WifiRequestStatus::Failed)
        ->and($request->admin_retry_count)->toBe(1);

    Queue::assertNothingPushed();

    $log = AdminAuditLog::query()
        ->where('action', 'wifi_request.retry_rejected')
        ->firstOrFail();

    expect($log->changes['reason'])->toBe('retry_limit_reached');
});

test('a genieacs failure leaves the request unchanged and is audited', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $request = adminRetryRequest();

    $client = Mockery::mock(GenieAcsClient::class);
    $client->shouldReceive('retryTask')->once()->andThrow(new RuntimeException('NBI failure at /api/tasks'));
    $this->app->instance(GenieAcsClient::class, $client);

    $this->actingAs($admin)
        ->post(route('admin.requests.retry', $request))
        ->assertRedirect(route('admin.requests.show', $request))
        ->assertSessionHas('error')
        ->assertSessionMissing('status');

    expect($request->refresh()->status)->toBe(WifiRequestStatus::Failed)
        ->and($request->admin_retry_count)->toBe(0);

    Queue::assertNothingPushed();

    $this->assertDatabaseHas('admin_audit_logs', [
        'action' => 'wifi_request.retry_failed',
        'auditable_id' => $request->id,
    ]);
});

test('retry never reads, displays, or audits the stored password', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $request = adminRetryRequest();
    $request->forceFill([
        'wifi_password_encrypted' => 'super-secret-password',
        'wifi_password_expires_at' => now()->addMinutes(2),
    ])->save();

    $response = $this->actingAs($admin)
        ->followingRedirects()
        ->post(route('admin.requests.retry', $request));

    $response->assertOk()->assertDontSee('super-secret-password');

    $log = AdminAuditLog::query()->where('action', 'wifi_request.retried')->firstOrFail();
    $encoded = json_encode($log->changes, JSON_THROW_ON_ERROR);

    expect($encoded)->not->toContain('super-secret-password')
        ->and($encoded)->not->toContain('wifi_password_encrypted');
});
