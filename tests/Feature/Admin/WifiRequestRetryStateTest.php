<?php

use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\WifiConfigurationService;

function retryableRequest(array $attributes = []): WifiChangeRequest
{
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();

    return WifiChangeRequest::factory()
        ->recycle($customer, $router)
        ->failed()
        ->create([
            'genieacs_task_id' => 'task-retry-1',
            ...$attributes,
        ]);
}

test('a failed request with a task id is retryable', function () {
    $request = retryableRequest();

    expect($request->isRetryable())->toBeTrue();
});

test('a timed out request with a task id is retryable', function () {
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();
    $request = WifiChangeRequest::factory()->recycle($customer, $router)->timedOut()->create([
        'genieacs_task_id' => 'task-retry-2',
    ]);

    expect($request->isRetryable())->toBeTrue();
});

test('non-terminal and successful requests are not retryable', function (string $state) {
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();
    $request = WifiChangeRequest::factory()->recycle($customer, $router)->{$state}()->create([
        'genieacs_task_id' => 'task-retry-3',
    ]);

    expect($request->isRetryable())->toBeFalse();
})->with(['pending', 'processing', 'successful']);

test('requests without a task id are not retryable', function (?string $taskId) {
    $request = retryableRequest(['genieacs_task_id' => $taskId]);

    expect($request->isRetryable())->toBeFalse();
})->with([null, '', '   ']);

test('requests at the retry cap are not retryable', function () {
    config(['genieacs.admin_retry_limit' => 2]);

    $request = retryableRequest(['admin_retry_count' => 2]);

    expect($request->isRetryable())->toBeFalse();
});

test('markRetried transitions the request and resets its attempt state', function () {
    $request = retryableRequest([
        'attempts' => 4,
        'error_message' => 'Old error',
    ]);

    $retried = app(WifiConfigurationService::class)->markRetried($request);

    $fresh = $request->refresh();

    expect($retried)->toBeTrue()
        ->and($fresh->status)->toBe(WifiRequestStatus::Processing)
        ->and($fresh->admin_retry_count)->toBe(1)
        ->and($fresh->attempts)->toBe(0)
        ->and($fresh->completed_at)->toBeNull()
        ->and($fresh->error_message)->toBeNull()
        ->and($fresh->submitted_at)->not->toBeNull();
});

test('markRetried refreshes the deadline so the monitor does not immediately time out', function () {
    $request = retryableRequest([
        'submitted_at' => now()->subHours(2),
        'completed_at' => now()->subHours(2),
    ]);

    app(WifiConfigurationService::class)->markRetried($request);

    $deadline = $request->refresh()->submitted_at?->addSeconds(
        array_sum(config('genieacs.retry_intervals_seconds')),
    );

    expect($deadline)->not->toBeNull()
        ->and(now()->greaterThanOrEqualTo($deadline))->toBeFalse();
});

test('markRetried returns false for non-retryable requests', function () {
    $request = retryableRequest(['genieacs_task_id' => null]);

    expect(app(WifiConfigurationService::class)->markRetried($request))->toBeFalse()
        ->and($request->refresh()->status)->toBe(WifiRequestStatus::Failed);
});

test('markRetried returns false when the request changed concurrently', function () {
    $request = retryableRequest();
    $stale = WifiChangeRequest::query()->findOrFail($request->id);

    WifiChangeRequest::query()->whereKey($request->id)->update([
        'status' => WifiRequestStatus::Successful->value,
    ]);

    expect(app(WifiConfigurationService::class)->markRetried($stale))->toBeFalse()
        ->and($request->refresh()->status)->toBe(WifiRequestStatus::Successful);
});
