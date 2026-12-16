<?php

namespace App\Http\Requests;

use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;
use App\Services\RouterService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Regex;
use Illuminate\Validation\Validator;

class ChangeWifiRequest extends FormRequest
{
    private ?Router $resolvedRouter = null;

    private bool $routerResolved = false;

    private ?RouterParameterMapping $resolvedMapping = null;

    private bool $mappingResolved = false;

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
        $mapping = $this->resolveMapping();
        $ssidMin = $mapping->ssid_min_length ?? 1;
        $ssidMax = $mapping->ssid_max_length ?? 32;
        $passwordMin = $mapping->password_min_length ?? 8;
        $passwordMax = $mapping->password_max_length ?? 63;

        $ssidRules = ['required', 'string', "min:{$ssidMin}", "max:{$ssidMax}", 'regex:/^[A-Za-z0-9 ._-]+$/'];
        $ssidPattern = $this->patternRule($mapping?->ssid_pattern);

        if ($ssidPattern !== null) {
            $ssidRules[] = $ssidPattern;
        }

        $passwordRules = ['required', 'string', "min:{$passwordMin}", "max:{$passwordMax}", 'regex:/^[\x20-\x7E]+$/'];
        $passwordPattern = $this->patternRule($mapping?->password_pattern);

        if ($passwordPattern !== null) {
            $passwordRules[] = $passwordPattern;
        }

        return [
            'router_id' => ['required', 'integer'],
            'ssid' => $ssidRules,
            'password' => $passwordRules,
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

                $router = $this->resolveRouter();

                if ($router === null) {
                    $validator->errors()->add(
                        'router_id',
                        __('The selected router is not available.'),
                    );

                    return;
                }

                $mapping = $this->resolveMapping();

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

                $hasRecentRequest = WifiChangeRequest::forUser($user)
                    ->where(function ($query): void {
                        $query->where('submitted_at', '>', now()->subMinutes(10))
                            ->orWhere(function ($nestedQuery): void {
                                $nestedQuery->whereNull('submitted_at')
                                    ->where('created_at', '>', now()->subMinutes(10));
                            });
                    })
                    ->exists();

                if ($hasRecentRequest) {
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

    /**
     * Resolve the router owned by the authenticated customer.
     */
    private function resolveRouter(): ?Router
    {
        if ($this->routerResolved) {
            return $this->resolvedRouter;
        }

        $this->routerResolved = true;
        $user = $this->user();
        $routerId = $this->integer('router_id');

        if (! $user instanceof User || $routerId <= 0) {
            return null;
        }

        $this->resolvedRouter = Router::forUser($user)->find($routerId);

        return $this->resolvedRouter;
    }

    /**
     * Resolve the enabled parameter mapping for the selected router.
     */
    private function resolveMapping(): ?RouterParameterMapping
    {
        if ($this->mappingResolved) {
            return $this->resolvedMapping;
        }

        $this->mappingResolved = true;
        $router = $this->resolveRouter();

        if ($router === null) {
            return null;
        }

        $this->resolvedMapping = app(RouterService::class)->resolveMapping($router);

        return $this->resolvedMapping;
    }

    /**
     * Build a regex rule for a valid optional pattern.
     */
    private function patternRule(?string $pattern): ?Regex
    {
        if (! is_string($pattern) || $pattern === '') {
            return null;
        }

        if (@preg_match($pattern, '') === false) {
            return null;
        }

        return Rule::regex($pattern);
    }
}
