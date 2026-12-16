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
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string}  $parameters
     * @return array{_id: string, device: string, status: string}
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
