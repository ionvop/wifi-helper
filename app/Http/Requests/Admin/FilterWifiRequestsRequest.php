<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\WifiRequestStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterWifiRequestsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $toRules = ['nullable', 'date'];

        if ($this->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        return [
            'status' => ['nullable', Rule::enum(WifiRequestStatus::class)],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Customer->value),
            ],
            'router_id' => ['nullable', 'integer', 'exists:routers,id'],
            'from' => ['nullable', 'date'],
            'to' => $toRules,
            'ssid' => ['nullable', 'string', 'max:255'],
        ];
    }
}
