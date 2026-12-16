<?php

use App\Enums\WifiRequestStatus;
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
use Illuminate\Contracts\Queue\Job;
use Illuminate\Support\Facades\Log;

function monitorJobRequest(): WifiChangeRequest
{
    $user = User::factory()->active()->create();
    $router = Router::factory()->for($user)->online()->create([
        'genieacs_device_id' => 'device-1',
    ]);
    RouterParameterMapping::factory()->forDevice($router)->create();

    return WifiChangeRequest::factory()->for($router)->for($user)->processing()->create([
        'requested_ssid' => 'New-WiFi',
        'genieacs_task_id' => 'task-1',
        'submitted_at' => now(),
    ]);
}

function handleMonitorJob(WifiChangeRequest $request): void
{
    (new MonitorGenieAcsTask($request->id))->handle(
        app(GenieAcsService::class),
        app(WifiConfigurationService::class),
        app(WifiPasswordReplayService::class),
        app(RouterService::class),
    );
}

test('pending task remains processing without false success', function () {
    $request = monitorJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('pending');
    $this->app->instance(GenieAcsClient::class, $client);
    $job = new MonitorGenieAcsTask($request->id);
    $queueJob = Mockery::mock(Job::class);
    $queueJob->shouldReceive('attempts')->andReturn(1);
    $queueJob->shouldReceive('release')->once()->with(10);
    $job->setJob($queueJob);

    $job->handle(
        app(GenieAcsService::class),
        app(WifiConfigurationService::class),
        app(WifiPasswordReplayService::class),
        app(RouterService::class),
    );

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Processing)
        ->and($request->completed_at)->toBeNull()
        ->and($request->attempts)->toBe(1);
});

test('queue exhaustion marks request timed out', function () {
    $request = monitorJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('pending');
    $this->app->instance(GenieAcsClient::class, $client);
    $job = new MonitorGenieAcsTask($request->id);

    $job->failed(new RuntimeException('Queue attempts exhausted.'));

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::TimedOut)
        ->and($request->completed_at)->not->toBeNull();
});

test('successful task plus ssid verification marks request successful', function () {
    $request = monitorJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('done');
    $client->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'NeverEchoThisPassword123!',
    ]);
    $this->app->instance(GenieAcsClient::class, $client);

    handleMonitorJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Successful)
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->error_message)->toBeNull();
});

test('failed verification marks request failed', function () {
    $request = monitorJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('done');
    $this->app->instance(GenieAcsClient::class, $client);

    handleMonitorJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Failed)
        ->and($request->error_message)->toBe('The Wi-Fi change could not be verified. Please try again.')
        ->and($request->completed_at)->not->toBeNull();
});

test('failed task marks request failed with a safe message', function () {
    $request = monitorJobRequest();
    $client = (new MockGenieAcsClient)->withTaskStatus('failed');
    $this->app->instance(GenieAcsClient::class, $client);

    handleMonitorJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Failed)
        ->and($request->error_message)->toBe('The Wi-Fi change could not be applied. Please try again.')
        ->and($request->completed_at)->not->toBeNull();
});

test('timeout marks request timed out', function () {
    $request = monitorJobRequest();
    $request->forceFill(['submitted_at' => now()->subSeconds(101)])->save();
    $client = (new MockGenieAcsClient)->withTaskStatus('queued');
    $this->app->instance(GenieAcsClient::class, $client);

    handleMonitorJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::TimedOut)
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->error_message)->toBe('The Wi-Fi change took too long. Please try again.');
});

test('a task that completes at the deadline is still verified', function () {
    $request = monitorJobRequest();
    $request->forceFill(['submitted_at' => now()->subSeconds(101)])->save();
    $client = (new MockGenieAcsClient)->withTaskStatus('done');
    $client->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'NeverEchoThisPassword123!',
    ]);
    $this->app->instance(GenieAcsClient::class, $client);

    handleMonitorJob($request);

    $request->refresh();
    expect($request->status)->toBe(WifiRequestStatus::Successful)
        ->and($request->completed_at)->not->toBeNull();
});

test('retry stops at the configured maximum', function () {
    config()->set('genieacs.retry_count', 1);
    config()->set('genieacs.retry_intervals_seconds', [10, 30, 60]);
    config()->set('genieacs.job_timeout_seconds', 80);
    config()->set('genieacs.unique_for_seconds', 240);

    $job = new MonitorGenieAcsTask(1);

    expect($job->tries)->toBe(2)
        ->and($job->backoff)->toBe([10, 30, 60])
        ->and($job->timeout)->toBe(80)
        ->and($job->uniqueFor())->toBe(240);
});

test('monitor failure logs include a request id', function () {
    $request = monitorJobRequest();
    Log::spy();

    (new MonitorGenieAcsTask($request->id, 'req-monitor-123'))->failed(new RuntimeException('Queue attempts exhausted.'));

    Log::shouldHaveReceived('error')
        ->once()
        ->with('Wi-Fi configuration monitor failed', Mockery::on(fn (array $context): bool => $context['request_id'] === 'req-monitor-123'));
});
