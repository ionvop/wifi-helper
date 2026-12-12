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
        class="min-w-0 flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
    >
    <button
        type="button"
        x-on:click="showPassword = ! showPassword"
        x-bind:aria-pressed="showPassword.toString()"
        x-bind:aria-label="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
        class="shrink-0 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
        x-text="showPassword ? @js(__('Hide')) : @js(__('Show'))"
    >
        {{ __('Show') }}
    </button>
</div>
