<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $identity = mb_strtolower(trim($request->string('identity')->toString()));
        $user = $this->findByIdentity($identity);
        $password = $request->string('password')->toString();

        if ($user === null || ! Hash::check($password, $user->password) || ! $this->isEligible($user)) {
            throw ValidationException::withMessages([
                'identity' => __('auth.failed'),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $destination = $user->isAdmin()
            ? route('admin.dashboard')
            : route('dashboard');

        return redirect()->intended($destination);
    }

    /**
     * Find a user by case-insensitive username, then case-insensitive email.
     */
    private function findByIdentity(string $identity): ?User
    {
        $user = User::query()
            ->whereRaw('LOWER(username) = ?', [$identity])
            ->first();

        if ($user instanceof User) {
            return $user;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$identity])
            ->first();

        return $user instanceof User ? $user : null;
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
     * Determine whether the authenticated account may access the application.
     */
    private function isEligible(User $user): bool
    {
        return $user->status?->isEligibleForWifiChanges() ?? false;
    }
}
