<?php

namespace App\Services\GenieACS;

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

class GenieAcsService
{
    private const TASK_STATUSES = ['queued', 'pending', 'done', 'failed', 'timedout', 'timeout'];

    /**
     * @var array<int, string>
     */
    private const FALLBACK_SSID_PATHS = [
        'Device.WiFi.SSID.1.SSID',
        'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID',
    ];

    public function __construct(private readonly GenieAcsClient $client) {}

    /**
     * @return array<int, array{deviceId: string, serialNumber: string|null, online: bool|null}>
     */
    public function getDevices(): array
    {
        $devices = $this->call('getDevices', fn (): array => $this->client->getDevices(), []);

        $normalized = [];

        foreach ($devices as $device) {
            if (is_array($device)) {
                $normalized[] = $this->normalizeDevice($device);
            }
        }

        return $normalized;
    }

    /**
     * @return array{deviceId: string, serialNumber: string|null, online: bool|null}
     */
    public function getDevice(string $deviceId): array
    {
        $device = $this->call('getDevice', fn (): array => $this->client->getDevice($deviceId), [
            'device_id' => $deviceId,
        ]);

        return $this->normalizeDevice($device, $deviceId);
    }

    /**
     * @return array{ssid: string|null}
     */
    public function getWifiSettings(string $deviceId, ?string $ssidParameter = null): array
    {
        $settings = $this->call(
            'getWifiSettings',
            fn (): array => $this->client->getWifiSettings($deviceId, $ssidParameter),
            ['device_id' => $deviceId],
        );

        $ssid = $this->stringValue($settings, ['ssid', 'SSID']);

        if ($ssid === null && $ssidParameter !== null) {
            $ssid = $this->extractParameter($settings, $ssidParameter);
        }

        if ($ssid === null) {
            foreach (self::FALLBACK_SSID_PATHS as $path) {
                $ssid = $this->extractParameter($settings, $path);

                if ($ssid !== null) {
                    break;
                }
            }
        }

        return [
            'ssid' => $ssid,
        ];
    }

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string}  $parameters
     * @return array{taskId: string|null, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        $task = $this->call(
            'changeWifiSettings',
            fn (): array => $this->client->changeWifiSettings($deviceId, $parameters),
            ['device_id' => $deviceId],
        );

        return $this->normalizeTask($task);
    }

    /**
     * @return array{taskId: string|null, status: string}
     */
    public function getTask(string $taskId): array
    {
        $task = $this->call('getTask', fn (): array => $this->client->getTask($taskId), [
            'task_id' => $taskId,
        ]);

        return $this->normalizeTask($task);
    }

    /**
     * @return array{taskId: string|null, status: string}
     */
    public function retryTask(string $taskId): array
    {
        $task = $this->call('retryTask', fn (): array => $this->client->retryTask($taskId), [
            'task_id' => $taskId,
        ]);

        return $this->normalizeTask($task);
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array{deviceId: string, serialNumber: string|null, online: bool|null}
     */
    private function normalizeDevice(array $device, ?string $fallbackDeviceId = null): array
    {
        $resolvedDeviceId = $this->stringValue($device, ['_id', '_deviceId_']) ?? $fallbackDeviceId ?? '';
        $serialNumber = $this->stringValue($device, ['serialNumber', 'serial_number'])
            ?? $this->nestedStringValue($device, ['_deviceId', '_SerialNumber']);

        return [
            'deviceId' => $resolvedDeviceId,
            'serialNumber' => $serialNumber,
            'online' => $this->deviceIsOnline($device),
        ];
    }

    /**
     * @param  callable(): mixed  $callback
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function call(string $operation, callable $callback, array $context): array
    {
        try {
            $result = $callback();
        } catch (GenieAcsException $exception) {
            throw $exception;
        } catch (RequestException $exception) {
            throw new GenieAcsException(
                context: [...$context, 'operation' => $operation, 'status' => $exception->response->status()],
                previous: $exception,
            );
        } catch (ConnectionException $exception) {
            throw new GenieAcsException(
                context: [...$context, 'operation' => $operation, 'connection_failure' => true],
                previous: $exception,
            );
        } catch (Throwable $exception) {
            throw new GenieAcsException(
                context: [...$context, 'operation' => $operation],
                previous: $exception,
            );
        }

        if (! is_array($result)) {
            throw new GenieAcsException(context: [...$context, 'operation' => $operation, 'invalid_response' => true]);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $keys
     */
    private function stringValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $payload[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $path
     */
    private function nestedStringValue(array $payload, array $path): ?string
    {
        $current = $payload;

        foreach ($path as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return is_string($current) && trim($current) !== '' ? $current : null;
    }

    /**
     * @param  array<string, mixed>  $device
     */
    private function extractParameter(array $device, string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        if (array_key_exists($path, $device)) {
            return $this->scalarString($device[$path]);
        }

        $current = $device;

        foreach (explode('.', $path) as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return $this->scalarString($current);
    }

    private function scalarString(mixed $value): ?string
    {
        if (is_string($value)) {
            return trim($value) === '' ? null : $value;
        }

        if (is_array($value)) {
            $inner = $value['_value'] ?? null;

            if (is_string($inner)) {
                return trim($inner) === '' ? null : $inner;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function deviceIsOnline(array $payload): ?bool
    {
        $lastInform = $payload['_lastInform'] ?? null;

        if (is_string($lastInform) && trim($lastInform) !== '') {
            try {
                $informedAt = CarbonImmutable::parse($lastInform);
                $threshold = (int) config('genieacs.online_threshold_seconds', 300);

                return $informedAt->greaterThanOrEqualTo(now()->subSeconds(max(1, $threshold)));
            } catch (Throwable) {
                // Fall through to legacy boolean keys.
            }
        }

        if (is_int($lastInform) || is_float($lastInform)) {
            $threshold = (int) config('genieacs.online_threshold_seconds', 300);

            return CarbonImmutable::createFromTimestamp((int) $lastInform)
                ->greaterThanOrEqualTo(now()->subSeconds(max(1, $threshold)));
        }

        foreach (['online', 'connected', 'reachable'] as $key) {
            $value = $payload[$key] ?? null;

            if (is_bool($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $task
     * @return array{taskId: string|null, status: string}
     */
    private function normalizeTask(array $task): array
    {
        $status = $this->stringValue($task, ['status', 'state']) ?? 'pending';
        $status = mb_strtolower(str_replace([' ', '-', '_'], '', $status));
        $allowedStatuses = array_map(
            fn (string $allowedStatus): string => str_replace([' ', '-', '_'], '', $allowedStatus),
            self::TASK_STATUSES,
        );

        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }

        if (in_array($status, ['timedout', 'timeout'], true)) {
            $status = 'timed_out';
        }

        return [
            'taskId' => $this->stringValue($task, ['_id', 'id', 'taskId']),
            'status' => $status,
        ];
    }
}
