<?php

namespace App\Services\GenieACS\Contracts;

interface GenieAcsClient
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDevices(): array;

    /**
     * @return array<string, mixed>
     */
    public function getDevice(string $deviceId): array;

    /**
     * @return array{ssid: string|null}
     */
    public function getWifiSettings(string $deviceId, ?string $ssidParameter = null): array;

    /**
     * Submit a Wi-Fi change task without blocking on a connection request.
     *
     * The returned task `_id` is polled by MonitorGenieAcsTask. When `uniqueKey`
     * is supplied, GenieACS replaces any existing task with the same device and
     * uniqueKey instead of inserting a duplicate.
     *
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string, uniqueKey?: string}  $parameters
     * @return array<string, mixed>
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array;

    /**
     * @return array<string, mixed>
     */
    public function getTask(string $taskId): array;

    /**
     * @return array<string, mixed>
     */
    public function retryTask(string $taskId): array;
}
