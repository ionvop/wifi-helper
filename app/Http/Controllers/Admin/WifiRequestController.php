<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WifiRequestStatus;
use App\Exceptions\GenieAcsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterWifiRequestsRequest;
use App\Jobs\MonitorGenieAcsTask;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\AdminAuditLogger;
use App\Services\GenieACS\GenieAcsFailureLogger;
use App\Services\GenieACS\GenieAcsService;
use App\Services\WifiConfigurationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WifiRequestController extends Controller
{
    /**
     * List configuration requests across all customers.
     */
    public function index(FilterWifiRequestsRequest $request): View
    {
        $filters = $request->validated();

        $query = WifiChangeRequest::query()
            ->select(WifiChangeRequest::SAFE_COLUMNS)
            ->with(['user', 'router'])
            ->latestFirst();

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['customer_id'])) {
            $query->where('user_id', $filters['customer_id']);
        }

        if (isset($filters['router_id'])) {
            $query->where('router_id', $filters['router_id']);
        }

        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        if (isset($filters['ssid'])) {
            $query->where('requested_ssid', 'like', '%'.$filters['ssid'].'%');
        }

        return view('admin.requests.index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => WifiRequestStatus::cases(),
            'customers' => User::customers()->orderBy('name')->get(['id', 'name', 'username', 'isp_customer_id']),
            'routers' => Router::query()->orderBy('genieacs_device_id')->get(['id', 'genieacs_device_id', 'model', 'user_id']),
        ]);
    }

    /**
     * Show a single configuration request without password-replay fields.
     */
    public function show(WifiChangeRequest $wifiChangeRequest): View
    {
        $wifiRequest = WifiChangeRequest::query()
            ->select(WifiChangeRequest::adminColumns())
            ->with(['user', 'router'])
            ->whereKey($wifiChangeRequest->getKey())
            ->firstOrFail();

        return view('admin.requests.show', [
            'wifiRequest' => $wifiRequest,
            'retryMessage' => $wifiRequest->isRetryable() ? null : $this->retryRejectionMessage($wifiRequest),
        ]);
    }

    /**
     * Retry a supported failed or timed-out request through GenieACS.
     */
    public function retry(
        Request $request,
        WifiChangeRequest $wifiChangeRequest,
        GenieAcsService $genieAcs,
        WifiConfigurationService $configuration,
        AdminAuditLogger $auditLogger,
        GenieAcsFailureLogger $failureLogger,
    ): RedirectResponse {
        $wifiRequest = WifiChangeRequest::query()
            ->select(WifiChangeRequest::adminColumns())
            ->whereKey($wifiChangeRequest->getKey())
            ->firstOrFail();

        /** @var User $admin */
        $admin = $request->user();

        if (! $wifiRequest->isRetryable()) {
            $auditLogger->record($admin, 'wifi_request.retry_rejected', $wifiRequest, [
                'reason' => $this->retryRejectionReason($wifiRequest),
            ]);

            return redirect()
                ->route('admin.requests.show', $wifiRequest)
                ->with('error', $this->retryRejectionMessage($wifiRequest));
        }

        $taskId = (string) $wifiRequest->genieacs_task_id;
        $requestId = $request->headers->get('X-Request-ID') ?: (string) Str::uuid();

        try {
            $genieAcs->retryTask($taskId);
        } catch (GenieAcsException $exception) {
            $failureLogger->log('Administrator Wi-Fi request retry failed', $exception, [
                'wifi_change_request_id' => $wifiRequest->id,
                'request_id' => $requestId,
            ]);

            $auditLogger->record($admin, 'wifi_request.retry_failed', $wifiRequest, [
                'reason' => 'genieacs_unavailable',
            ]);

            return redirect()
                ->route('admin.requests.show', $wifiRequest)
                ->with('error', __('The router management service is temporarily unavailable. Please try again.'));
        }

        $previousStatus = $wifiRequest->status;
        $previousRetryCount = $wifiRequest->admin_retry_count;

        if (! $configuration->markRetried($wifiRequest)) {
            $auditLogger->record($admin, 'wifi_request.retry_rejected', $wifiRequest, [
                'reason' => 'state_changed',
            ]);

            return redirect()
                ->route('admin.requests.show', $wifiRequest)
                ->with('error', __('This request can no longer be retried.'));
        }

        $auditLogger->record($admin, 'wifi_request.retried', $wifiRequest, [
            'status' => [
                'from' => $previousStatus->value,
                'to' => WifiRequestStatus::Processing->value,
            ],
            'admin_retry_count' => [
                'from' => $previousRetryCount,
                'to' => $wifiRequest->admin_retry_count,
            ],
        ]);

        MonitorGenieAcsTask::dispatch($wifiRequest->id, $requestId);

        return redirect()
            ->route('admin.requests.show', $wifiRequest)
            ->with('status', __('The request was queued for another attempt.'));
    }

    /**
     * Explain why a request cannot be retried.
     */
    private function retryRejectionReason(WifiChangeRequest $wifiRequest): string
    {
        if (! in_array($wifiRequest->status, [WifiRequestStatus::Failed, WifiRequestStatus::TimedOut], true)) {
            return 'status_not_retryable';
        }

        if (! is_string($wifiRequest->genieacs_task_id) || trim($wifiRequest->genieacs_task_id) === '') {
            return 'missing_task_id';
        }

        return 'retry_limit_reached';
    }

    /**
     * Get a customer-safe message explaining why retry is unavailable.
     */
    private function retryRejectionMessage(WifiChangeRequest $wifiRequest): string
    {
        return match ($this->retryRejectionReason($wifiRequest)) {
            'status_not_retryable' => __('Only failed or timed-out requests can be retried.'),
            'missing_task_id' => __('This request has no router task to resume. The customer must submit a new request.'),
            default => __('This request has reached the administrator retry limit.'),
        };
    }
}
