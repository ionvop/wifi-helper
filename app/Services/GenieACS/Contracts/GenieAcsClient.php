<?php

namespace App\Services\GenieACS\Contracts;

interface GenieAcsClient
{
    /**
     * @return array{_id: string, _deviceId_: string, serialNumber?: string}
     */
    public function getDevice(string $deviceId): array;

    /**
     * @return array{ssid: string, passwordParameter: string, password?: string}
     */
    public function getWifiSettings(string $deviceId): array;

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string}  $parameters
     * @return array{_id: string, device: string, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array;

    /**
     * @return array{_id: string, status: string, device?: string}
     */
    public function getTask(string $taskId): array;

    /**
     * @return array{_id: string, status: string, device?: string}
     */
    public function retryTask(string $taskId): array;
}
