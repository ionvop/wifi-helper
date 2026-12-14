<?php

namespace App\Services\GenieACS;

use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class GenieAcsApiClient implements GenieAcsClient
{
    public function getDevice(string $deviceId): array
    {
        return $this->request()->get('/devices/'.rawurlencode($deviceId))->throw()->json();
    }

    public function getWifiSettings(string $deviceId): array
    {
        return $this->request()->get('/devices/'.rawurlencode($deviceId).'/parameters')->throw()->json();
    }

    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        return $this->request()->post('/tasks', [
            'device' => $deviceId,
            'name' => 'setParameterValues',
            'parameterValues' => [
                ['name' => $parameters['ssidParameter'], 'value' => $parameters['ssid']],
                ['name' => $parameters['passwordParameter'], 'value' => $parameters['password']],
            ],
        ])->throw()->json();
    }

    public function getTask(string $taskId): array
    {
        return $this->request()->get('/tasks/'.rawurlencode($taskId))->throw()->json();
    }

    public function retryTask(string $taskId): array
    {
        return $this->request()->post('/tasks/'.rawurlencode($taskId).'/retry')->throw()->json();
    }

    private function request(): PendingRequest
    {
        $baseUrl = rtrim((string) config('genieacs.base_url'), '/');
        $port = (int) config('genieacs.nbi_port', 7557);

        if ($port > 0 && ! $this->baseUrlHasPort($baseUrl)) {
            $baseUrl .= ':'.$port;
        }

        $request = Http::baseUrl($baseUrl)
            ->connectTimeout((int) config('genieacs.connect_timeout', 10))
            ->timeout((int) config('genieacs.http_timeout_seconds', 60))
            ->acceptJson()
            ->asJson();

        $username = config('genieacs.username');
        $password = config('genieacs.password');

        if (is_string($username) && $username !== '' && is_string($password)) {
            $request->withBasicAuth($username, $password);
        }

        return $request;
    }

    private function baseUrlHasPort(string $baseUrl): bool
    {
        $host = parse_url($baseUrl, PHP_URL_HOST);

        if (! is_string($host)) {
            return false;
        }

        return parse_url($baseUrl, PHP_URL_PORT) !== null;
    }
}
