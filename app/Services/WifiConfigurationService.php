<?php

namespace App\Services;

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;

class WifiConfigurationService
{
    /**
     * Mark a pending request as processing after GenieACS accepts its task.
     */
    public function markProcessing(WifiChangeRequest $request, string $taskId): bool
    {
        return $this->transition($request, WifiRequestStatus::Pending, WifiRequestStatus::Processing, [
            'genieacs_task_id' => $taskId,
            'error_message' => null,
        ]);
    }

    /**
     * Mark an active request as failed with a customer-safe message.
     */
    public function markFailed(WifiChangeRequest $request, string $errorMessage): bool
    {
        return $this->transitionFrom($request, [WifiRequestStatus::Pending, WifiRequestStatus::Processing], WifiRequestStatus::Failed, [
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Mark a processing request as successfully applied.
     */
    public function markSuccessful(WifiChangeRequest $request): bool
    {
        return $this->transition($request, WifiRequestStatus::Processing, WifiRequestStatus::Successful, [
            'error_message' => null,
        ]);
    }

    /**
     * Mark a processing request as timed out.
     */
    public function markTimedOut(WifiChangeRequest $request): bool
    {
        return $this->transition($request, WifiRequestStatus::Processing, WifiRequestStatus::TimedOut, [
            'error_message' => 'The Wi-Fi change took too long. Please try again.',
        ]);
    }

    /**
     * Mark an active request as cancelled.
     */
    public function markCancelled(WifiChangeRequest $request): bool
    {
        return $this->transitionFrom($request, [WifiRequestStatus::Pending, WifiRequestStatus::Processing], WifiRequestStatus::Cancelled, [
            'error_message' => null,
        ]);
    }

    /**
     * Record a nonterminal poll attempt.
     */
    public function recordAttempt(WifiChangeRequest $request, WifiRequestStatus $status): bool
    {
        if ($request->status !== $status) {
            return false;
        }

        return $this->transition($request, $status, $status, []);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(WifiChangeRequest $request, WifiRequestStatus $from, WifiRequestStatus $to, array $attributes): bool
    {
        return $this->transitionFrom($request, [$from], $to, $attributes);
    }

    /**
     * @param  array<int, WifiRequestStatus>  $fromStatuses
     * @param  array<string, mixed>  $attributes
     */
    private function transitionFrom(WifiChangeRequest $request, array $fromStatuses, WifiRequestStatus $to, array $attributes): bool
    {
        $fromValues = array_map(fn (WifiRequestStatus $status): string => $status->value, $fromStatuses);

        $payload = [
            'status' => $to,
            'attempts' => $request->attempts + 1,
            ...$attributes,
        ];

        if (! $to->isActive()) {
            $payload['completed_at'] = now();
            $payload['wifi_password_encrypted'] = null;
            $payload['wifi_password_expires_at'] = null;
        }

        $updated = WifiChangeRequest::where('id', $request->id)
            ->whereIn('status', $fromValues)
            ->update($payload);

        if ($updated > 0) {
            $request->forceFill($payload);
        }

        return $updated > 0;
    }
}
