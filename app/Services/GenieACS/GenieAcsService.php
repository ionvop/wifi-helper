<?php

namespace App\Services\GenieACS;

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

class GenieAcsService
{
    private const TASK_STATUSES = ['queued', 'pending', 'done', 'failed', 'timedout', 'timeout'];

    public function __construct(private readonly GenieAcsClient $client) {}

    /**
     * @return array{deviceId: string, serialNumber: string|null, online: bool|null}
     */
    public function getDevice(string $deviceId): array
    {
        $device = $this->call('getDevice', fn (): array => $this->client->getDevice($deviceId), [
            'device_id' => $deviceId,
        ]);

        $resolvedDeviceId = $this->stringValue($device, ['_id', '_deviceId_']) ?? $deviceId;
        $serialNumber = $this->stringValue($device, ['serialNumber', 'serial_number']);

        return [
            'deviceId' => $resolvedDeviceId,
            'serialNumber' => $serialNumber,
            'online' => $this->deviceIsOnline($device),
        ];
    }

    /**
     * @return array{ssid: string|null, ssidParameter: string|null, passwordParameter: string|null, password: string|null}
     */
    public function getWifiSettings(string $deviceId): array
    {
        $settings = $this->call('getWifiSettings', fn (): array => $this->client->getWifiSettings($deviceId), [
            'device_id' => $deviceId,
        ]);

        return [
            'ssid' => $this->stringValue($settings, ['ssid', 'SSID']),
            'ssidParameter' => $this->stringValue($settings, ['ssidParameter', 'ssid_parameter']),
            'passwordParameter' => $this->stringValue($settings, ['passwordParameter', 'password_parameter']),
            'password' => $this->stringValue($settings, ['password']),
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
     */
    private function deviceIsOnline(array $payload): ?bool
    {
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
