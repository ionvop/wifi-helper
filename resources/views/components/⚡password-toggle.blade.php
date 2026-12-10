<?php

use Livewire\Component;

new class extends Component
{
    public bool $showPassword = false;

    public function togglePassword(): void
    {
        $this->showPassword = ! $this->showPassword;
    }
};
?>

<div class="flex items-center gap-2">
    <input
        id="password"
        name="password"
        type="{{ $showPassword ? 'text' : 'password' }}"
        autocomplete="new-password"
        minlength="8"
        maxlength="63"
        required
        class="min-w-0 flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
    >
    <button
        type="button"
        wire:click="togglePassword"
        wire:bind:aria-pressed="showPassword"
        aria-label="{{ $showPassword ? __('Hide password') : __('Show password') }}"
        class="shrink-0 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
    >
        {{ $showPassword ? __('Hide') : __('Show') }}
    </button>
</div>