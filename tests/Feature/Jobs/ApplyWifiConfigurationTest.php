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
        ->and($request->genieacs_task_id)->toBe('mock-task-device-1')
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

test('submission failure marks request failed with a safe message', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withConnectionFailure();
    $this->app->instance(GenieAcsClient::class, $client);
    Log::spy();

    handleApplyJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Failed)
        ->and($request->error_message)->toBe('The Wi-Fi change could not be submitted. Please try again.')
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->wifi_password_encrypted)->toBeNull();
    Log::shouldHaveReceived('error')
        ->once()
        ->with('Wi-Fi configuration submission failed', Mockery::on(function (array $context) {
            return $context['wifi_change_request_id'] > 0
                && ! in_array('NeverEchoThisPassword123!', $context, true);
        }));
});

test('failure logs exclude credentials from exception messages', function () {
    $request = applyJobRequest();
    $client = (new MockGenieAcsClient)->withConnectionFailure();
    $this->app->instance(GenieAcsClient::class, $client);
    Log::spy();

    handleApplyJob($request);

    Log::shouldHaveReceived('error')
        ->once()
        ->with('Wi-Fi configuration submission failed', Mockery::on(function (array $context) use ($request) {
            $serialized = json_encode($context, JSON_THROW_ON_ERROR);

            return $context['wifi_change_request_id'] === $request->id
                && $context['exception_type'] === GenieAcsException::class
                && ! str_contains($serialized, 'NeverEchoThisPassword123!')
                && ! str_contains($serialized, 'https://acs.internal')
                && ! str_contains($serialized, 'serial-123');
        }));
});

test('job retry settings come from configuration', function () {
    config()->set('genieacs.retry_count', 2);
    config()->set('genieacs.retry_intervals_seconds', [5, 15, 30]);
    config()->set('genieacs.timeout_seconds', 45);

    $job = new ApplyWifiConfiguration(1);

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([5, 15, 30])
        ->and($job->timeout)->toBe(45);
});
