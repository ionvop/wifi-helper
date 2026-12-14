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

test('retrieves a device with basic authentication and configured timeouts', function () {
    Http::fake([
        'acs.example.com:7557/devices/device-1' => Http::response(['_id' => 'device-1']),
    ]);

    $result = (new GenieAcsApiClient)->getDevice('device-1');

    expect($result)->toBe(['_id' => 'device-1']);
    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://acs.example.com:7557/devices/device-1'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('nbi-user:secret-password'))
            && $request->hasHeader('Accept', 'application/json');
    });
});

test('retrieves wifi parameters', function () {
    Http::fake([
        'acs.example.com:7557/devices/device-1/parameters' => Http::response(['ssid' => 'Home-WiFi']),
    ]);

    expect((new GenieAcsApiClient)->getWifiSettings('device-1'))->toBe(['ssid' => 'Home-WiFi']);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://acs.example.com:7557/devices/device-1/parameters');
});

test('submits a wifi change task', function () {
    Http::fake([
        'acs.example.com:7557/tasks' => Http::response(['_id' => 'task-1', 'status' => 'queued']),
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
            && $request->url() === 'https://acs.example.com:7557/tasks'
            && $request['device'] === 'device-1'
            && $request['name'] === 'setParameterValues'
            && $request['parameterValues'][0] === ['name' => 'Device.WiFi.SSID.1.SSID', 'value' => 'New-WiFi']
            && $request['parameterValues'][1] === ['name' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase', 'value' => 'SecretPassword123!'];
    });
});

test('retrieves a task', function () {
    Http::fake([
        'acs.example.com:7557/tasks/task-1' => Http::response(['_id' => 'task-1', 'status' => 'done']),
    ]);

    expect((new GenieAcsApiClient)->getTask('task-1')['status'])->toBe('done');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://acs.example.com:7557/tasks/task-1');
});

test('retries a task', function () {
    Http::fake([
        'acs.example.com:7557/tasks/task-1/retry' => Http::response(['_id' => 'task-1', 'status' => 'queued']),
    ]);

    expect((new GenieAcsApiClient)->retryTask('task-1')['status'])->toBe('queued');
    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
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
