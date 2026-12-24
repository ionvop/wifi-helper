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
        'acs.example.com:7557/devices/?*' => Http::response([
            ['_id' => 'device-1', '_deviceId' => ['_SerialNumber' => 'SERIAL-1']],
            ['_id' => 'device-2', '_deviceId' => ['_SerialNumber' => 'SERIAL-2']],
        ]),
    ]);

    $result = (new GenieAcsApiClient)->getDevices();

    expect($result)->toHaveCount(2)
        ->and($result[0]['_id'])->toBe('device-1');
    Http::assertSent(function (Request $request): bool {
        $query = apiClientQuery($request);

        return $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://acs.example.com:7557/devices/?')
            && ($query['projection'] ?? null) === '_id,_lastInform,_deviceId';
    });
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

test('submits a wifi change task without a connection request and with a unique key', function () {
    Http::fake([
        'acs.example.com:7557/devices/device-1/tasks*' => Http::response(['_id' => 'task-1', 'device' => 'device-1']),
    ]);

    $result = (new GenieAcsApiClient)->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'SecretPassword123!',
        'uniqueKey' => 'wifi-request-42',
    ]);

    expect($result['_id'])->toBe('task-1');
    Http::assertSent(function (Request $request) {
        return $request->method() === 'POST'
            && $request->url() === 'https://acs.example.com:7557/devices/device-1/tasks'
            && ! isset($request['device'])
            && $request['name'] === 'setParameterValues'
            && $request['uniqueKey'] === 'wifi-request-42'
            && $request['parameterValues'] === [
                ['Device.WiFi.SSID.1.SSID', 'New-WiFi', 'xsd:string'],
                ['Device.WiFi.AccessPoint.1.Security.KeyPassphrase', 'SecretPassword123!', 'xsd:string'],
            ];
    });
});

test('encodes device ids in the task endpoint path', function () {
    Http::fake([
        'acs.example.com:7557/devices/*/tasks*' => Http::response(['_id' => 'task-1']),
    ]);

    (new GenieAcsApiClient)->changeWifiSettings('00236a-96318REF-SR360NA0A4%2D0003196', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'SecretPassword123!',
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url()
        === 'https://acs.example.com:7557/devices/00236a-96318REF-SR360NA0A4%252D0003196/tasks');
});

test('reports a queued task as pending', function () {
    Http::fake([
        'acs.example.com:7557/tasks/*' => Http::response([
            ['_id' => 'task-1', 'device' => 'device-1', 'name' => 'setParameterValues'],
        ]),
        'acs.example.com:7557/faults/*' => Http::response([]),
    ]);

    expect((new GenieAcsApiClient)->getTask('task-1')['status'])->toBe('pending');
    Http::assertSent(function (Request $request) {
        $query = apiClientQuery($request);

        return str_starts_with($request->url(), 'https://acs.example.com:7557/tasks/?')
            && json_decode($query['query'] ?? '{}', true) === ['_id' => 'task-1'];
    });
});

test('reports a faulted task as failed', function () {
    Http::fake([
        'acs.example.com:7557/tasks/*' => Http::response([
            ['_id' => 'task-1', 'device' => 'device-1', 'name' => 'setParameterValues'],
        ]),
        'acs.example.com:7557/faults/*' => Http::response([
            ['_id' => 'device-1:task_task-1', 'code' => '9003', 'message' => 'Invalid parameter value'],
        ]),
    ]);

    expect((new GenieAcsApiClient)->getTask('task-1')['status'])->toBe('failed');
    Http::assertSent(function (Request $request) {
        $query = apiClientQuery($request);

        return str_starts_with($request->url(), 'https://acs.example.com:7557/faults/?')
            && json_decode($query['query'] ?? '{}', true) === ['_id' => 'device-1:task_task-1'];
    });
});

test('reports an absent task as done', function () {
    Http::fake([
        'acs.example.com:7557/tasks/*' => Http::response([]),
    ]);

    expect((new GenieAcsApiClient)->getTask('task-1'))->toBe(['_id' => 'task-1', 'status' => 'done']);
});

test('retries a task with an empty response body', function () {
    Http::fake([
        'acs.example.com:7557/tasks/task-1/retry' => Http::response('', 200),
    ]);

    expect((new GenieAcsApiClient)->retryTask('task-1'))->toBe(['_id' => 'task-1', 'status' => 'queued']);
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
