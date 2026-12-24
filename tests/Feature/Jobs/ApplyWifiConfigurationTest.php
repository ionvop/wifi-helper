<?php

use App\Enums\WifiRequestStatus;
use App\Exceptions\GenieAcsException;
use App\Jobs\ApplyWifiConfiguration;
use App\Jobs\MonitorGenieAcsTask;
use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\GenieAcsService;
use App\Services\GenieACS\MockGenieAcsClient;
use App\Services\RouterService;
use App\Services\WifiConfigurationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

function applyJobRequest(string $password = 'NeverEchoThisPassword123!'): WifiChangeRequest
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create([
        'genieacs_device_id' => 'device-1',
        'manufacturer' => 'DemoBrand',
        'model' => 'DR-1000',
        'firmware_version' => '1.0.0',
    ]);
    RouterParameterMapping::factory()->forDevice($router)->create();

    $request = WifiChangeRequest::factory()->for($router)->for($user)->create([
        'requested_ssid' => 'New-WiFi',
        'submitted_at' => now(),
    ]);

    app(WifiPasswordReplayService::class)->store($request, $password);

    return $request;
}

function handleApplyJob(WifiChangeRequest $request): void
{
    (new ApplyWifiConfiguration($request->id))->handle(
        app(GenieAcsService::class),
        app(RouterService::class),
        app(WifiConfigurationService::class),
        app(WifiPasswordReplayService::class),
    );
}

test('accepted task stores task id and dispatches monitor job', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('queued');
    $this->app->instance(GenieAcsClient::class, $client);
    Bus::fake([MonitorGenieAcsTask::class]);

    handleApplyJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Processing)
        ->and($request->genieacs_task_id)->toBe('mock-task-wifi-request-'.$request->id)
        ->and($request->wifi_password_encrypted)->toBeNull()
        ->and($request->wifi_password_expires_at)->toBeNull();
    Bus::assertDispatched(MonitorGenieAcsTask::class, fn (MonitorGenieAcsTask $job) => $job->wifiChangeRequestId === $request->id);
});

test('duplicate job does not create a second genieacs task', function () {
    $request = applyJobRequest();
    $request->forceFill([
        'status' => WifiRequestStatus::Processing,
        'genieacs_task_id' => 'existing-task',
    ])->save();
    $client = (new MockGenieAcsClient)->withTaskStatus('queued');
    $this->app->instance(GenieAcsClient::class, $client);
    Bus::fake([MonitorGenieAcsTask::class]);

    handleApplyJob($request);

    $request->refresh();
    expect($request->genieacs_task_id)->toBe('existing-task')
        ->and($request->status)->toBe(WifiRequestStatus::Processing);
    Bus::assertNotDispatched(MonitorGenieAcsTask::class);
});

test('two apply runs for the same request submit the same unique key', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('queued');
    $this->app->instance(GenieAcsClient::class, $client);
    Bus::fake([MonitorGenieAcsTask::class]);

    handleApplyJob($request);
    $firstTaskId = $request->refresh()->genieacs_task_id;

    // Simulate a worker that died after the NBI accepted the task but before
    // the request transitioned to Processing.
    $request->forceFill([
        'status' => WifiRequestStatus::Pending,
        'genieacs_task_id' => null,
    ])->save();
    app(WifiPasswordReplayService::class)->store($request, 'NeverEchoThisPassword123!');

    handleApplyJob($request);

    $request->refresh();
    expect($firstTaskId)->toBe('mock-task-wifi-request-'.$request->id)
        ->and($request->genieacs_task_id)->toBe($firstTaskId)
        ->and($request->status)->toBe(WifiRequestStatus::Processing);
});

test('transient submission failure preserves replay material and is retryable', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withConnectionFailure();
    $this->app->instance(GenieAcsClient::class, $client);
    Log::spy();

    try {
        handleApplyJob($request);
        $this->fail('Expected a GenieAcsException.');
    } catch (GenieAcsException) {
        // Expected: Laravel will retry the job.
    }

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Pending)
        ->and($request->error_message)->toBeNull()
        ->and($request->completed_at)->toBeNull()
        ->and($request->wifi_password_encrypted)->not->toBeNull();
    Log::shouldHaveReceived('error')
        ->once()
        ->with('Wi-Fi configuration submission failed', Mockery::on(function (array $context) {
            return $context['wifi_change_request_id'] > 0
                && is_string($context['request_id'])
                && $context['request_id'] !== ''
                && ! in_array('NeverEchoThisPassword123!', $context, true);
        }));
});

test('failure logs exclude credentials from exception messages', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withConnectionFailure();
    $this->app->instance(GenieAcsClient::class, $client);
    Log::spy();

    try {
        handleApplyJob($request);
    } catch (GenieAcsException) {
        // Expected: Laravel will retry the job.
    }

    Log::shouldHaveReceived('error')
        ->once()
        ->with('Wi-Fi configuration submission failed', Mockery::on(function (array $context) use ($request) {
            $serialized = json_encode($context, JSON_THROW_ON_ERROR);

            return $context['wifi_change_request_id'] === $request->id
                && $context['exception_type'] === GenieAcsException::class
                && is_string($context['request_id'])
                && $context['request_id'] !== ''
                && ! str_contains($serialized, 'NeverEchoThisPassword123!')
                && ! str_contains($serialized, 'https://acs.internal')
                && ! str_contains($serialized, 'serial-123');
        }));
});

test('job retry settings come from configuration', function () {
    config()->set('genieacs.retry_count', 2);
    config()->set('genieacs.retry_intervals_seconds', [5, 15, 30]);
    config()->set('genieacs.job_timeout_seconds', 45);
    config()->set('genieacs.unique_for_seconds', 120);

    $job = new ApplyWifiConfiguration(1);

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([5, 15, 30])
        ->and($job->timeout)->toBe(45)
        ->and($job->uniqueFor())->toBe(120);
});

test('the default job timeout exceeds the http timeout', function () {
    expect(config('genieacs.job_timeout_seconds'))->toBeGreaterThan(config('genieacs.http_timeout_seconds'));
});

test('the apply job passes its request id to the monitor job', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('queued');
    $this->app->instance(GenieAcsClient::class, $client);
    Bus::fake([MonitorGenieAcsTask::class]);

    (new ApplyWifiConfiguration($request->id, 'req-apply-123'))->handle(
        app(GenieAcsService::class),
        app(RouterService::class),
        app(WifiConfigurationService::class),
        app(WifiPasswordReplayService::class),
    );

    Bus::assertDispatched(MonitorGenieAcsTask::class, fn (MonitorGenieAcsTask $job): bool => $job->requestId === 'req-apply-123');
});
