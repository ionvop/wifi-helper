<?php

namespace App\Services\GenieACS;

use App\Exceptions\GenieAcsException;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenieAcsFailureLogger
{
    /**
     * Log an allow-listed subset of a GenieACS failure without credentials or device internals.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(string $message, Throwable $exception, array $context = []): void
    {
        $safeContext = [
            'wifi_change_request_id' => $context['wifi_change_request_id'] ?? null,
            'request_id' => $context['request_id'] ?? null,
            'exception_type' => $exception::class,
        ];

        if ($exception instanceof GenieAcsException) {
            $safeContext['operation'] = $exception->context()['operation'] ?? null;
            $safeContext['status'] = $exception->context()['status'] ?? null;
            $safeContext['connection_failure'] = $exception->context()['connection_failure'] ?? null;
            $safeContext['invalid_response'] = $exception->context()['invalid_response'] ?? null;
        }

        Log::error($message, $safeContext);
    }
}
