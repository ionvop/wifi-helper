<?php

namespace App\Http\Requests;

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\RouterService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ChangeWifiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $ssid = $this->input('ssid');

        if (is_string($ssid)) {
            $this->merge(['ssid' => trim($ssid)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'router_id' => ['required', 'integer'],
            'ssid' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9 ._-]+$/'],
            'password' => ['required', 'string', 'min:8', 'max:63', 'regex:/^[\x20-\x7E]+$/'],
            'password_confirmation' => ['required', 'string', 'same:password'],
            'idempotency_key' => ['required', 'string', 'uuid'],
            'confirmed' => ['required', 'accepted'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $user */
                $user = $this->user();

                $router = Router::forUser($user)
                    ->find($this->integer('router_id'));

                if ($router === null) {
                    $validator->errors()->add(
                        'router_id',
                        __('The selected router is not available.'),
                    );

                    return;
                }

                $mapping = app(RouterService::class)->resolveMapping($router);

                if ($mapping === null) {
                    $validator->errors()->add(
                        'router_id',
                        __('This router does not support Wi-Fi configuration yet.'),
                    );

                    return;
                }

                $ssid = $this->string('ssid')->toString();

                $recentRequestCount = WifiChangeRequest::forUser($user)
                    ->where(function ($query): void {
                        $query->where('submitted_at', '>=', now()->subMinutes(60))
                            ->orWhere(function ($nestedQuery): void {
                                $nestedQuery->whereNull('submitted_at')
                                    ->where('created_at', '>=', now()->subMinutes(60));
                            });
                    })
                    ->count();

                if ($recentRequestCount >= 5) {
                    $validator->errors()->add(
                        'ssid',
                        __('Too many Wi-Fi change requests. Please try again later.'),
                    );

                    return;
                }

                $lastRequestAt = WifiChangeRequest::forUser($user)
                    ->where(function ($query): void {
                        $query->where('submitted_at', '>', now()->subMinutes(10))
                            ->orWhere(function ($nestedQuery): void {
                                $nestedQuery->whereNull('submitted_at')
                                    ->where('created_at', '>', now()->subMinutes(10));
                            });
                    })
                    ->max('submitted_at');

                if ($lastRequestAt !== null) {
                    $validator->errors()->add(
                        'ssid',
                        __('Please wait before submitting another Wi-Fi change.'),
                    );

                    return;
                }

                $duplicateSsid = WifiChangeRequest::forUser($user)
                    ->where('router_id', $router->id)
                    ->where('requested_ssid', $ssid)
                    ->active()
                    ->exists();

                if ($duplicateSsid) {
                    $validator->errors()->add(
                        'ssid',
                        __('An identical request for this Wi-Fi name is already in progress.'),
                    );
                }

                $duplicateKey = WifiChangeRequest::forUser($user)
                    ->where('idempotency_key', $this->string('idempotency_key')->toString())
                    ->exists();

                if ($duplicateKey) {
                    $validator->errors()->add(
                        'idempotency_key',
                        __('This request has already been submitted.'),
                    );
                }
            },
        ];
    }
}
