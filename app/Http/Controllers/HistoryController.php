<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HistoryController extends Controller
{
    /**
     * The columns that are safe to expose to customers.
     *
     * @var list<string>
     */
    private const SAFE_COLUMNS = [
        'id',
        'router_id',
        'user_id',
        'requested_ssid',
        'status',
        'error_message',
        'submitted_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Show the authenticated customer's paginated configuration history.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        /** @var LengthAwarePaginator<int, WifiChangeRequest> $requests */
        $requests = WifiChangeRequest::forUser($user)
            ->select(self::SAFE_COLUMNS)
            ->latestFirst()
            ->paginate(15);

        return view('wifi.history', [
            'requests' => $requests,
        ]);
    }
}
