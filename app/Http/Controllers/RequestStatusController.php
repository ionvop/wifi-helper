<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RequestStatusController extends Controller
{
    /**
     * Show the status of a specific request or the customer's latest request.
     */
    public function show(Request $request, ?WifiChangeRequest $wifiChangeRequest = null): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($wifiChangeRequest !== null) {
            $wifiChangeRequest = WifiChangeRequest::forUser($user)
                ->select(WifiChangeRequest::SAFE_COLUMNS)
                ->findOrFail($wifiChangeRequest->id);
        } else {
            $wifiChangeRequest = WifiChangeRequest::forUser($user)
                ->select(WifiChangeRequest::SAFE_COLUMNS)
                ->latestFirst()
                ->first();
        }

        return view('wifi.status', [
            'wifiChangeRequest' => $wifiChangeRequest,
        ]);
    }
}
