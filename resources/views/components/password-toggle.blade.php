<div
    class="flex items-center gap-2"
    x-data="{ showPassword: false }"
>
    <input
        id="password"
        name="password"
        x-bind:type="showPassword ? 'text' : 'password'"
        type="password"
        autocomplete="new-password"
        minlength="8"
        maxlength="63"
        required
        class="input input-lg min-w-0 flex-1"
        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
    >
    <button
        type="button"
        x-on:click="showPassword = ! showPassword"
        x-bind:aria-pressed="showPassword.toString()"
        x-bind:aria-label="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
        class="btn btn-outline btn-lg shrink-0"
        x-text="showPassword ? @js(__('Hide')) : @js(__('Show'))"
    >
        {{ __('Show') }}
    </button>
</div>
