<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WifiRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show the administrator dashboard summary.
     */
    public function index(): View
    {
        /** @var array<string, int> $customerCounts */
        $customerCounts = User::customers()
            ->toBase()
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        /** @var array<string, int> $routerCounts */
        $routerCounts = Router::query()
            ->toBase()
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        /** @var array<string, int> $requestCounts */
        $requestCounts = WifiChangeRequest::query()
            ->toBase()
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $recentFailures = WifiChangeRequest::query()
            ->select(WifiChangeRequest::adminColumns())
            ->with(['user', 'router'])
            ->whereIn('status', [WifiRequestStatus::Failed->value, WifiRequestStatus::TimedOut->value])
            ->latestFirst()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'customerCounts' => $customerCounts,
            'customerTotal' => array_sum($customerCounts),
            'routerCounts' => $routerCounts,
            'routerTotal' => array_sum($routerCounts),
            'requestCounts' => $requestCounts,
            'requestTotal' => array_sum($requestCounts),
            'recentFailures' => $recentFailures,
        ]);
    }
}
