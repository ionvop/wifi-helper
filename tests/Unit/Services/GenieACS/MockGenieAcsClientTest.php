<?php

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\MockGenieAcsClient;

test('returns a found device', function () {
    $client = new MockGenieAcsClient;

    expect($client->getDevice('device-1'))->toBe([
        '_id' => 'device-1',
        '_deviceId_' => 'device-1',
        'serialNumber' => 'DEMO-SERIAL-0001',
        'online' => true,
    ]);
});

test('returns a deterministic device list', function () {
    $client = new MockGenieAcsClient;

    expect($client->getDevices())->toBe([[
        '_id' => 'mock-device-0001',
        '_deviceId_' => 'mock-device-0001',
        'serialNumber' => 'DEMO-SERIAL-0001',
        'online' => true,
    ]]);
});

test('returns an empty device list when the device is missing', function () {
    $client = (new MockGenieAcsClient)->withMissingDevice();

    expect($client->getDevices())->toBe([]);
});

test('throws when the device is missing', function () {
    $client = (new MockGenieAcsClient)->withMissingDevice();

    expect(fn () => $client->getDevice('missing-device'))->toThrow(GenieAcsException::class);
});

test('retrieves wifi parameters successfully', function () {
    $client = new MockGenieAcsClient;

    expect($client->getWifiSettings('device-1'))->toBe([
        'ssid' => 'Demo-WiFi',
        'passwordParameter' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase',
        'password' => '',
    ]);
});

test('returns the stored ssid regardless of the parameter path', function () {
    $client = new MockGenieAcsClient;

    expect($client->getWifiSettings('device-1', 'Device.WiFi.SSID.1.SSID')['ssid'])->toBe('Demo-WiFi');
});

test('throws when wifi parameter retrieval fails', function () {
    $client = (new MockGenieAcsClient)->withWifiRetrievalFailure();

    expect(fn () => $client->getWifiSettings('device-1'))->toThrow(GenieAcsException::class);
});

test('accepts a wifi change task', function () {
    $client = new MockGenieAcsClient;

    expect($client->changeWifiSettings('device-1', [
        'ssid' => 'New-WiFi',
        'ssidParameter' => 'Device.WiFi.SSID.1.SSID',
        'passwordParameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
        'password' => 'SecretPassword123!',
    ]))->toBe([
        '_id' => 'mock-task-device-1',
        'device' => 'device-1',
        'status' => 'queued',
    ]);
});

test('reports a pending task', function () {
    $client = (new MockGenieAcsClient)->withTaskStatus('pending');

    expect($client->getTask('task-1')['status'])->toBe('pending');
});

test('reports a successful task', function () {
    $client = (new MockGenieAcsClient)->withTaskStatus('done');

    expect($client->getTask('task-1')['status'])->toBe('done');
});

test('reports a failed task', function () {
    $client = (new MockGenieAcsClient)->withTaskStatus('failed');

    expect($client->getTask('task-1')['status'])->toBe('failed');
});

test('reports a timed out task', function () {
    $client = (new MockGenieAcsClient)->withTaskStatus('timed_out');

    expect($client->getTask('task-1')['status'])->toBe('timed_out');
});

test('throws when the router is offline', function () {
    $client = (new MockGenieAcsClient)->withRouterOffline();

    expect(fn () => $client->getWifiSettings('device-1'))
        ->toThrow(GenieAcsException::class, 'The router is offline.');
});

test('throws when the connection fails', function () {
    $client = (new MockGenieAcsClient)->withConnectionFailure();

    expect(fn () => $client->getDevice('device-1'))
        ->toThrow(GenieAcsException::class, 'The router management service is unavailable.');
});

test('retries a task by returning it to the queue', function () {
    $client = (new MockGenieAcsClient)->withTaskStatus('failed');

    expect($client->retryTask('task-1')['status'])->toBe('queued')
        ->and($client->getTask('task-1')['status'])->toBe('queued');
});
