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
    'cancelled' => [WifiRequestStatus::Cancelled, 'cancelled'],
]);

test('only pending and processing requests are active', function (WifiRequestStatus $status, bool $active) {
    expect($status->isActive())->toBe($active);
})->with([
    'pending' => [WifiRequestStatus::Pending, true],
    'processing' => [WifiRequestStatus::Processing, true],
    'successful' => [WifiRequestStatus::Successful, false],
    'failed' => [WifiRequestStatus::Failed, false],
    'timed out' => [WifiRequestStatus::TimedOut, false],
    'cancelled' => [WifiRequestStatus::Cancelled, false],
]);
