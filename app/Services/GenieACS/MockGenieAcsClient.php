<?php

namespace App\Services\GenieACS;

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class MockGenieAcsClient implements GenieAcsClient
{
    /**
     * Seconds the simulated router takes to apply a change before the task reports "done".
     */
    private const TASK_COMPLETION_DELAY_SECONDS = 5;

    /**
     * Seconds a simulated task or device record stays in the cache.
     */
    private const STATE_CACHE_TTL_SECONDS = 3600;

    /**
     * In-memory state used when no cache repository is supplied (e.g. unit tests).
     *
     * @var array<string, mixed>
     */
    private array $memory = [];

    public function __construct(private readonly ?CacheRepository $cache = null) {}

    private bool $deviceFound = true;

    private bool $wifiRetrievalSucceeds = true;

    private bool $routerOnline = true;

    private bool $connectionFails = false;

    private ?string $forcedTaskStatus = null;

    private string $deviceId = 'mock-device-0001';

    private string $ssid = 'Demo-WiFi';

    private string $passwordParameter = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase';

    private string $appliedPassword = '';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDevices(): array
    {
        $this->assertConnected('getDevices');

        if (! $this->deviceFound) {
            return [];
        }

        return [[
            '_id' => $this->deviceId,
            '_deviceId_' => $this->deviceId,
            'serialNumber' => 'DEMO-SERIAL-0001',
            'online' => $this->routerOnline,
        ]];
    }

    /**
     * @return array{_id: string, _deviceId_: string, serialNumber: string, online: bool}
     */
    public function getDevice(string $deviceId): array
    {
        $this->assertConnected('getDevice');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'getDevice', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'getDevice', 'device_id' => $deviceId, 'offline' => true]);
        }

        return [
            '_id' => $deviceId,
            '_deviceId_' => $deviceId,
            'serialNumber' => 'DEMO-SERIAL-0001',
            'online' => true,
        ];
    }

    /**
     * @return array{ssid: string, passwordParameter: string, password: string}
     */
    public function getWifiSettings(string $deviceId, ?string $ssidParameter = null): array
    {
        $this->assertConnected('getWifiSettings');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'getWifiSettings', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'getWifiSettings', 'device_id' => $deviceId, 'offline' => true]);
        }

        if (! $this->wifiRetrievalSucceeds) {
            throw new GenieAcsException('Wi-Fi parameters could not be retrieved.', [
                'operation' => 'getWifiSettings',
                'device_id' => $deviceId,
            ]);
        }

        $settings = $this->getState($this->deviceCacheKey($deviceId));

        if (is_array($settings)) {
            return [
                'ssid' => (string) ($settings['ssid'] ?? $this->ssid),
                'passwordParameter' => (string) ($settings['passwordParameter'] ?? $this->passwordParameter),
                'password' => (string) ($settings['password'] ?? $this->appliedPassword),
            ];
        }

        return [
            'ssid' => $this->ssid,
            'passwordParameter' => $this->passwordParameter,
            'password' => $this->appliedPassword,
        ];
    }

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string, uniqueKey?: string}  $parameters
     * @return array{_id: string, device: string, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        $this->assertConnected('changeWifiSettings');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'changeWifiSettings', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'changeWifiSettings', 'device_id' => $deviceId, 'offline' => true]);
        }

        $this->ssid = $parameters['ssid'];
        $this->passwordParameter = $parameters['passwordParameter'];
        $this->appliedPassword = $parameters['password'];
        $this->deviceId = $deviceId;

        $uniqueKey = $parameters['uniqueKey'] ?? null;
        $taskId = is_string($uniqueKey) && $uniqueKey !== ''
            ? 'mock-task-'.$uniqueKey
            : 'mock-task-'.$deviceId;

        $this->putState($this->deviceCacheKey($deviceId), [
            'ssid' => $this->ssid,
            'passwordParameter' => $this->passwordParameter,
            'password' => $this->appliedPassword,
        ]);

        // Keying the task by uniqueKey mirrors GenieACS replacing an existing
        // task with the same device + uniqueKey instead of duplicating it.
        $this->putState($this->taskCacheKey($taskId), [
            'device' => $deviceId,
            'uniqueKey' => $uniqueKey,
            'status' => 'queued',
            'completes_at' => now()->addSeconds(self::TASK_COMPLETION_DELAY_SECONDS)->getTimestamp(),
        ]);

        return [
            '_id' => $taskId,
            'device' => $deviceId,
            'status' => 'queued',
        ];
    }

    /**
     * @return array{_id: string, status: string, device: string}
     */
    public function getTask(string $taskId): array
    {
        $this->assertConnected('getTask');

        if ($this->forcedTaskStatus !== null) {
            return [
                '_id' => $taskId,
                'status' => $this->forcedTaskStatus,
                'device' => $this->deviceId,
            ];
        }

        $task = $this->getState($this->taskCacheKey($taskId));

        if (! is_array($task)) {
            return [
                '_id' => $taskId,
                'status' => 'queued',
                'device' => $this->deviceId,
            ];
        }

        $status = (string) ($task['status'] ?? 'queued');

        if ($status === 'queued' && now()->getTimestamp() >= (int) ($task['completes_at'] ?? 0)) {
            $status = 'done';
            $task['status'] = $status;
            $this->putState($this->taskCacheKey($taskId), $task);
        }

        return [
            '_id' => $taskId,
            'status' => $status,
            'device' => (string) ($task['device'] ?? $this->deviceId),
        ];
    }

    /**
     * @return array{_id: string, status: string, device: string}
     */
    public function retryTask(string $taskId): array
    {
        $this->assertConnected('retryTask');

        $this->forcedTaskStatus = null;

        $task = $this->getState($this->taskCacheKey($taskId));
        $device = is_array($task) ? (string) ($task['device'] ?? $this->deviceId) : $this->deviceId;

        $this->putState($this->taskCacheKey($taskId), [
            'device' => $device,
            'status' => 'queued',
            'completes_at' => now()->addSeconds(self::TASK_COMPLETION_DELAY_SECONDS)->getTimestamp(),
        ]);

        return [
            '_id' => $taskId,
            'status' => 'queued',
            'device' => $device,
        ];
    }

    public function withMissingDevice(): static
    {
        $this->deviceFound = false;

        return $this;
    }

    public function withWifiRetrievalFailure(): static
    {
        $this->wifiRetrievalSucceeds = false;

        return $this;
    }

    public function withTaskStatus(string $status): static
    {
        $this->forcedTaskStatus = $status;

        return $this;
    }

    public function withRouterOnline(): static
    {
        $this->routerOnline = true;

        return $this;
    }

    public function withRouterOffline(): static
    {
        $this->routerOnline = false;

        return $this;
    }

    public function withConnectionFailure(): static
    {
        $this->connectionFails = true;

        return $this;
    }

    private function taskCacheKey(string $taskId): string
    {
        return 'genieacs-mock:task:'.$taskId;
    }

    private function deviceCacheKey(string $deviceId): string
    {
        return 'genieacs-mock:device:'.$deviceId;
    }

    private function getState(string $key): mixed
    {
        if ($this->cache === null) {
            return $this->memory[$key] ?? null;
        }

        return $this->cache->get($key);
    }

    private function putState(string $key, mixed $value): void
    {
        if ($this->cache === null) {
            $this->memory[$key] = $value;

            return;
        }

        $this->cache->put($key, $value, self::STATE_CACHE_TTL_SECONDS);
    }

    private function assertConnected(string $operation): void
    {
        if ($this->connectionFails) {
            throw new GenieAcsException('The router management service is unavailable.', [
                'operation' => $operation,
                'connection_failure' => true,
            ]);
        }
    }
}
