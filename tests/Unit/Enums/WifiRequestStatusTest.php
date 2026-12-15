<?php

use App\Enums\WifiRequestStatus;

test('cases expose the expected backed values', function (WifiRequestStatus $status, string $value) {
    expect($status->value)->toBe($value);
})->with([
    'pending' => [WifiRequestStatus::Pending, 'pending'],
    'processing' => [WifiRequestStatus::Processing, 'processing'],
    'successful' => [WifiRequestStatus::Successful, 'successful'],
    'failed' => [WifiRequestStatus::Failed, 'failed'],
    'timed out' => [WifiRequestStatus::TimedOut, 'timed_out'],
]);

test('only pending and processing requests are active', function (WifiRequestStatus $status, bool $active) {
    expect($status->isActive())->toBe($active);
})->with([
    'pending' => [WifiRequestStatus::Pending, true],
    'processing' => [WifiRequestStatus::Processing, true],
    'successful' => [WifiRequestStatus::Successful, false],
    'failed' => [WifiRequestStatus::Failed, false],
    'timed out' => [WifiRequestStatus::TimedOut, false],
]);

test('customer labels use plain language', function (WifiRequestStatus $status, string $label) {
    expect($status->customerLabel())->toBe($label);
})->with([
    'pending' => [WifiRequestStatus::Pending, 'Waiting to start'],
    'processing' => [WifiRequestStatus::Processing, 'Updating'],
    'successful' => [WifiRequestStatus::Successful, 'Done'],
    'failed' => [WifiRequestStatus::Failed, "Didn't work"],
    'timed out' => [WifiRequestStatus::TimedOut, 'Took too long'],
]);

test('customer descriptions explain what is happening', function (WifiRequestStatus $status) {
    expect($status->customerDescription())->not->toBeEmpty();
})->with([
    'pending' => [WifiRequestStatus::Pending],
    'processing' => [WifiRequestStatus::Processing],
    'successful' => [WifiRequestStatus::Successful],
    'failed' => [WifiRequestStatus::Failed],
    'timed out' => [WifiRequestStatus::TimedOut],
]);
