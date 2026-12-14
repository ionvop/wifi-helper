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
     * Show the authenticated customer's paginated configuration history.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        /** @var LengthAwarePaginator<int, WifiChangeRequest> $requests */
        $requests = WifiChangeRequest::forUser($user)
            ->select(WifiChangeRequest::SAFE_COLUMNS)
            ->latestFirst()
            ->paginate(15);

        return view('wifi.history', [
            'requests' => $requests,
        ]);
    }
}
