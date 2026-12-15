<?php

namespace App\Services;

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use Illuminate\Support\Facades\DB;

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
        return $this->transition($request, WifiRequestStatus::Processing, WifiRequestStatus::Successful, []);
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
     * Mark a stale pending request as timed out.
     */
    public function markStalePendingTimedOut(WifiChangeRequest $request): bool
    {
        return $this->transition($request, WifiRequestStatus::Pending, WifiRequestStatus::TimedOut, [
            'error_message' => 'The Wi-Fi change took too long. Please try again.',
        ]);
    }

    /**
     * Return a failed or timed-out request to processing for an administrator retry.
     */
    public function markRetried(WifiChangeRequest $request): bool
    {
        if (! $request->isRetryable()) {
            return false;
        }

        $submittedAt = now();
        $limit = $request->retryLimit();

        $updated = WifiChangeRequest::where('id', $request->id)
            ->whereIn('status', [WifiRequestStatus::Failed->value, WifiRequestStatus::TimedOut->value])
            ->whereNotNull('genieacs_task_id')
            ->where('genieacs_task_id', '!=', '')
            ->where('admin_retry_count', '<', $limit)
            ->update([
                'status' => WifiRequestStatus::Processing->value,
                'submitted_at' => $submittedAt,
                'completed_at' => null,
                'error_message' => null,
                'attempts' => 0,
                'admin_retry_count' => DB::raw('admin_retry_count + 1'),
                'wifi_password_encrypted' => null,
                'wifi_password_expires_at' => null,
            ]);

        if ($updated > 0) {
            $request->forceFill([
                'status' => WifiRequestStatus::Processing,
                'submitted_at' => $submittedAt,
                'completed_at' => null,
                'error_message' => null,
                'attempts' => 0,
                'admin_retry_count' => $request->admin_retry_count + 1,
                'wifi_password_encrypted' => null,
                'wifi_password_expires_at' => null,
            ]);
        }

        return $updated > 0;
    }

    /**
     * Record a nonterminal poll attempt.
     */
    public function recordAttempt(WifiChangeRequest $request, WifiRequestStatus $status): bool
    {
        if ($request->status !== $status) {
            return false;
        }

        $updated = WifiChangeRequest::where('id', $request->id)
            ->where('status', $status->value)
            ->increment('attempts');

        if ($updated > 0) {
            $request->forceFill(['attempts' => $request->attempts + 1]);
        }

        return $updated > 0;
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
            'status' => $to->value,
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
