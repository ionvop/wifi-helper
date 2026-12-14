<?php

namespace App\Jobs;

use App\Enums\WifiRequestStatus;
use App\Exceptions\GenieAcsException;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\GenieAcsFailureLogger;
use App\Services\GenieACS\GenieAcsService;
use App\Services\RouterService;
use App\Services\WifiConfigurationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ApplyWifiConfiguration implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The maximum number of attempts.
     */
    public int $tries;

    /**
     * The delays between retries, in seconds.
     *
     * @var array<int, int>
     */
    public array $backoff;

    /**
     * The maximum execution time, in seconds.
     */
    public int $timeout;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $wifiChangeRequestId)
    {
        $retryCount = config('genieacs.retry_count', 3);
        $this->tries = is_numeric($retryCount) ? max(1, (int) $retryCount + 1) : 4;

        $intervals = config('genieacs.retry_intervals_seconds', [10, 30, 60]);
        $this->backoff = is_array($intervals) ? array_values(array_map('intval', $intervals)) : [10, 30, 60];

        $timeout = config('genieacs.task_timeout_seconds', 60);
        $this->timeout = is_numeric($timeout) ? max(1, (int) $timeout) : 60;
    }

    /**
     * Execute the job.
     */
    public function handle(
        GenieAcsService $genieAcs,
        RouterService $routerService,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
    ): void {
        $request = WifiChangeRequest::with(['router', 'user'])->find($this->wifiChangeRequestId);

        if ($request === null || ! $request->status->isActive()) {
            return;
        }

        if ($request->status !== WifiRequestStatus::Pending || is_string($request->genieacs_task_id)) {
            return;
        }

        $router = $request->router()->first();
        $mapping = $router === null ? null : $routerService->resolveMapping($router);

        if ($router === null || $mapping === null) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        $deviceId = $router->genieacs_device_id;

        if (! is_string($deviceId) || $deviceId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        $password = $passwordReplay->consume($request);

        if ($password === null) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        try {
            $task = $genieAcs->changeWifiSettings($deviceId, [
                'ssid' => $request->requested_ssid ?? '',
                'ssidParameter' => $mapping->ssid_parameter,
                'passwordParameter' => $mapping->password_parameter,
                'password' => $password,
            ]);
        } catch (GenieAcsException $exception) {
            app(GenieAcsFailureLogger::class)->log('Wi-Fi configuration submission failed', $exception, [
                'wifi_change_request_id' => $this->wifiChangeRequestId,
                'request_id' => request()->headers->get('X-Request-ID'),
            ]);

            $passwordReplay->restore($request, $password);

            throw $exception;
        } catch (Throwable $exception) {
            app(GenieAcsFailureLogger::class)->log('Wi-Fi configuration submission failed', $exception, [
                'wifi_change_request_id' => $this->wifiChangeRequestId,
                'request_id' => request()->headers->get('X-Request-ID'),
            ]);

            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        $taskId = $task['taskId'];

        if (! is_string($taskId) || $taskId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        if (! $configuration->markProcessing($request, $taskId)) {
            return;
        }

        MonitorGenieAcsTask::dispatch($request->id);
    }

    /**
     * Handle a job failure without leaking credentials.
     */
    public function failed(?Throwable $exception): void
    {
        $request = WifiChangeRequest::find($this->wifiChangeRequestId);

        if ($request !== null && $request->status->isActive()) {
            app(WifiConfigurationService::class)->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');
            app(WifiPasswordReplayService::class)->forget($request);
        }

        app(GenieAcsFailureLogger::class)->log(
            'Wi-Fi configuration submission job failed',
            $exception ?? new \RuntimeException('Unknown failure'),
            ['wifi_change_request_id' => $this->wifiChangeRequestId],
        );
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return (string) $this->wifiChangeRequestId;
    }
}
