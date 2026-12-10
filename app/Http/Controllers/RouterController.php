<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\RouterInformationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RouterController extends Controller
{
    /**
     * Show an assigned router to its owner.
     */
    public function show(Request $request, Router $router, RouterInformationService $routerInformation): View
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Router $ownedRouter */
        $ownedRouter = Router::forUser($user)
            ->with('wifiChangeRequests')
            ->findOrFail($router->id);

        $latestRequest = WifiChangeRequest::forUser($user)
            ->with('router')
            ->latestFirst()
            ->first();

        $wifi = $routerInformation->currentWifiSsid($ownedRouter);

        return view('router.show', [
            'user' => $user,
            'router' => $ownedRouter,
            'ssid' => $wifi['ssid'],
            'ssidUnavailable' => $wifi['unavailableMessage'],
            'latestRequest' => $latestRequest,
        ]);
    }
}
