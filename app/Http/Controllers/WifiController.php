<?php

namespace App\Http\Controllers;

use App\Enums\WifiRequestStatus;
use App\Http\Requests\ChangeWifiRequest;
use App\Jobs\ApplyWifiConfiguration;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\RouterInformationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WifiController extends Controller
{
    /**
     * Show the combined Wi-Fi settings form.
     */
    public function create(Request $request, RouterInformationService $routerInformation): View
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Router|null $router */
        $router = Router::forUser($user)
            ->with('wifiChangeRequests')
            ->latestFirst()
            ->first();

        $wifi = $router === null
            ? ['ssid' => null, 'unavailableMessage' => __('No router is assigned to your account.')]
            : $routerInformation->currentWifiSsid($router);

        return view('wifi.settings', [
            'router' => $router,
            'currentSsid' => $wifi['ssid'],
            'ssidUnavailable' => $wifi['unavailableMessage'],
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    /**
     * Accept a Wi-Fi configuration request.
     */
    public function store(ChangeWifiRequest $request, WifiPasswordReplayService $passwordReplay): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $wifiChangeRequest = DB::transaction(function () use ($request, $user, $passwordReplay): WifiChangeRequest {
            $wifiChangeRequest = WifiChangeRequest::create([
                'router_id' => $request->integer('router_id'),
                'user_id' => $user->id,
                'requested_ssid' => $request->string('ssid')->toString(),
                'status' => WifiRequestStatus::Pending,
                'attempts' => 0,
                'idempotency_key' => $request->string('idempotency_key')->toString(),
                'submitted_at' => now(),
            ]);

            $passwordReplay->store($wifiChangeRequest, $request->string('password')->toString());
            ApplyWifiConfiguration::dispatch($wifiChangeRequest->id)->afterCommit();

            return $wifiChangeRequest;
        });

        return redirect()->route('wifi.requests.status')
            ->with('status', __('Your Wi-Fi change request has been accepted.'));
    }
}
