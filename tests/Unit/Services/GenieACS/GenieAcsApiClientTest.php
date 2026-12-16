<?php

use App\Services\GenieACS\GenieAcsApiClient;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(TestCase::class);

beforeEach(function () {
    config()->set('genieacs.base_url', 'https://acs.example.com');
    config()->set('genieacs.nbi_port', 7557);
    config()->set('genieacs.username', 'nbi-user');
    config()->set('genieacs.password', 'secret-password');
    config()->set('genieacs.connect_timeout', 3);
    config()->set('genieacs.http_timeout_seconds', 12);

    Http::preventStrayRequests();
});

function apiClientQuery(Request $request): array
{
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}

test('retrieves the device list', function () {
    Http::fake([
        'acs.example.com:7557/devices/' => Http::response([
            ['_id' => 'device-1', '_deviceId' => ['_SerialNumber' => 'SERIAL-1']],
            ['_id' => 'device-2', '_deviceId' => ['_SerialNumber' => 'SERIAL-2']],
        ]),
    ]);

    $result = (new GenieAcsApiClient)->getDevices();

    expect($result)->toHaveCount(2)
        ->and($result[0]['_id'])->toBe('device-1');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://acs.example.com:7557/devices/');
});

test('retrieves a device with basic authentication and configured timeouts', function () {
    Http::fake([
        'acs.example.com:7557/devices/*' => Http::response([
            ['_id' => 'device-1', '_deviceId' => ['_SerialNumber' => 'SERIAL-1']],
        ]),
    ]);

    $result = (new GenieAcsApiClient)->getDevice('device-1');

    expect($result['_id'])->toBe('device-1');
    Http::assertSent(function (Request $request) {
        $query = apiClientQuery($request);

        return str_starts_with($request->url(), 'https://acs.example.com:7557/devices/?')
            && json_decode($query['query'] ?? '{}', true) === ['_id' => 'device-1']
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('nbi-user:secret-password'))
            && $request->hasHeader('Accept', 'application/json');
    });
});

test('retrieves wifi parameters from the nested device tree', function () {
    Http::fake([
        'acs.example.com:7557/devices/*' => Http::response([
            [
                '_id' => 'device-1',
                'Device' => [
                    'WiFi' => [
                        'SSID' => [
                            '1' => [
                                'SSID' => ['_value' => 'Home-WiFi', '_type' => 'xsd:string'],
                            ],
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    expect((new GenieAcsApiClient)->getWifiSettings('device-1', 'Device.WiFi.SSID.1.SSID'))
        ->toBe(['ssid' => 'Home-WiFi']);
    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://acs.example.com:7557/devices/?'));
});

test('submits a wifi change task with parameter value triples', function () {
    Http::fake([
        'acs.example.com:7557/tasks/' => Http::response(['_id' => 'task-1', 'status' => 'queued']),
    ]);

    $result = (new GenieAcsApiClient)->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'SecretPassword123!',
    ]);

    expect($result['_id'])->toBe('task-1');
    Http::assertSent(function (Request $request) {
        return $request->method() === 'POST'
            && $request->url() === 'https://acs.example.com:7557/tasks/'
            && $request['device'] === 'device-1'
            && $request['name'] === 'setParameterValues'
            && $request['parameterValues'][0] === ['Device.WiFi.SSID.1.SSID', 'New-WiFi', 'xsd:string']
            && $request['parameterValues'][1] === ['Device.WiFi.AccessPoint.1.Security.KeyPassphrase', 'SecretPassword123!', 'xsd:string'];
    });
});

test('retrieves a task through the query endpoint', function () {
    Http::fake([
        'acs.example.com:7557/tasks/*' => Http::response([
            ['_id' => 'task-1', 'status' => 'done'],
        ]),
    ]);

    expect((new GenieAcsApiClient)->getTask('task-1')['status'])->toBe('done');
    Http::assertSent(function (Request $request) {
        $query = apiClientQuery($request);

        return str_starts_with($request->url(), 'https://acs.example.com:7557/tasks/?')
            && json_decode($query['query'] ?? '{}', true) === ['_id' => 'task-1'];
    });
});

test('retries a task', function () {
    Http::fake([
        'acs.example.com:7557/tasks/task-1/retry' => Http::response(['_id' => 'task-1', 'status' => 'queued']),
    ]);

    expect((new GenieAcsApiClient)->retryTask('task-1')['status'])->toBe('queued');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://acs.example.com:7557/tasks/task-1/retry');
});

test('propagates http errors', function () {
    Http::fake([
        'acs.example.com:7557/devices/*' => Http::response(['error' => 'not found'], 404),
    ]);

    expect(fn () => (new GenieAcsApiClient)->getDevice('missing-device'))->toThrow('404');
});

test('propagates connection failures', function () {
    Http::fake([
        'acs.example.com:7557/devices/*' => Http::failedConnection(),
    ]);

    expect(fn () => (new GenieAcsApiClient)->getDevice('device-1'))->toThrow(ConnectionException::class);
});
