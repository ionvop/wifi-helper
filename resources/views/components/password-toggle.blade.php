@props([
    'name' => 'password',
    'id' => null,
    'autocomplete' => 'new-password',
    'error' => null,
])

@php
    $id = $id ?? $name;
    $errorKey = $error ?? $name;
@endphp

<div
    class="relative"
    x-data="{ showPassword: false }"
>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        x-bind:type="showPassword ? 'text' : 'password'"
        type="password"
        autocomplete="{{ $autocomplete }}"
        minlength="8"
        maxlength="63"
        required
        class="input input-lg w-full pr-12"
        @error($errorKey) aria-invalid="true" aria-describedby="{{ $errorKey }}-error" @enderror
    >
    <button
        type="button"
        x-on:click="showPassword = ! showPassword"
        aria-pressed="false"
        x-bind:aria-pressed="showPassword.toString()"
        aria-label="{{ __('Show password') }}"
        x-bind:aria-label="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
        class="btn btn-ghost btn-sm btn-circle absolute inset-y-0 right-2 my-auto"
    >
        <x-icon name="eye" x-show="! showPassword" />
        <x-icon name="eye-slash" x-show="showPassword" style="display: none;" />
    </button>
</div>
