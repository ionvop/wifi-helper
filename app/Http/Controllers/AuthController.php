<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Show the customer login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the customer and start a session.
     *
     * @throws ValidationException
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $identity = $request->string('identity')->toString();

        $user = User::query()
            ->where('username', $identity)
            ->orWhere('email', $identity)
            ->first();

        $credentials = $user === null
            ? null
            : [
                $this->identityColumn($user, $identity) => $identity,
                'password' => $request->input('password'),
            ];

        if ($credentials === null || ! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'identity' => __('auth.failed'),
            ]);
        }

        if (! $this->isEligible($user)) {
            Auth::logout();

            throw ValidationException::withMessages([
                'identity' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Log the customer out and invalidate the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Determine which unique column matched the submitted identity.
     */
    private function identityColumn(User $user, string $identity): string
    {
        return $user->username === $identity ? 'username' : 'email';
    }

    /**
     * Determine whether the authenticated account may access the application.
     */
    private function isEligible(User $user): bool
    {
        return $user->status?->isEligibleForWifiChanges() ?? false;
    }
}
