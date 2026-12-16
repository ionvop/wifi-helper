<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRouterParameterMappingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'enabled' => $this->boolean('enabled'),
            'ssid_pattern' => $this->filled('ssid_pattern') ? $this->input('ssid_pattern') : null,
            'password_pattern' => $this->filled('password_pattern') ? $this->input('password_pattern') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'manufacturer' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'firmware_version' => ['nullable', 'string', 'max:255'],
            'data_model' => ['required', 'string', Rule::in(['TR-098', 'TR-181'])],
            'ssid_parameter' => ['required', 'string', 'max:255'],
            'password_parameter' => ['required', 'string', 'max:255'],
            'ssid_min_length' => ['required', 'integer', 'min:1', 'max:32'],
            'ssid_max_length' => ['required', 'integer', 'min:1', 'max:32', 'gte:ssid_min_length'],
            'ssid_pattern' => ['nullable', 'string', 'max:255', $this->validRegexRule()],
            'password_min_length' => ['required', 'integer', 'min:1', 'max:63'],
            'password_max_length' => ['required', 'integer', 'min:1', 'max:63', 'gte:password_min_length'],
            'password_pattern' => ['nullable', 'string', 'max:255', $this->validRegexRule()],
            'enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * Validate that an optional pattern is a valid regular expression.
     */
    private function validRegexRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if (@preg_match($value, '') === false) {
                $fail(__('The :attribute must be a valid regular expression.'));
            }
        };
    }
}
