<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\RouterInformationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show the authenticated customer's dashboard.
     */
    public function index(Request $request, RouterInformationService $routerInformation): View
    {
        /** @var User $user */
        $user = $request->user();

        $router = Router::forUser($user)
            ->with('wifiChangeRequests')
            ->latestFirst()
            ->first();

        $latestRequest = WifiChangeRequest::forUser($user)
            ->with('router')
            ->latestFirst()
            ->first();

        $wifi = $router === null
            ? ['ssid' => null, 'unavailableMessage' => null]
            : $routerInformation->currentWifiSsid($router);

        return view('dashboard.index', [
            'user' => $user,
            'router' => $router,
            'ssid' => $wifi['ssid'],
            'ssidUnavailable' => $wifi['unavailableMessage'],
            'latestRequest' => $latestRequest,
        ]);
    }
}
