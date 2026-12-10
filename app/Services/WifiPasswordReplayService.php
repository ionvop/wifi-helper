<?php

namespace App\Services;

use App\Models\WifiChangeRequest;

class WifiPasswordReplayService
{
    /**
     * Store the password for a short, bounded replay window.
     */
    public function store(WifiChangeRequest $request, string $password): void
    {
        $request->forceFill([
            'wifi_password_encrypted' => $password,
            'wifi_password_expires_at' => now()->addSeconds($this->ttlSeconds()),
        ])->save();
    }

    /**
     * Read and consume the password once, only while the replay window is open.
     */
    public function consume(WifiChangeRequest $request): ?string
    {
        if (! $request->status->isActive() || $request->wifi_password_expires_at?->isPast()) {
            $this->forget($request);

            return null;
        }

        $password = $request->wifi_password_encrypted;

        if (! is_string($password) || $password === '') {
            return null;
        }

        $request->forceFill([
            'wifi_password_encrypted' => null,
            'wifi_password_expires_at' => null,
        ])->save();

        return $password;
    }

    /**
     * Delete any stored replay material.
     */
    public function forget(WifiChangeRequest $request): void
    {
        if ($request->wifi_password_encrypted === null && $request->wifi_password_expires_at === null) {
            return;
        }

        $request->forceFill([
            'wifi_password_encrypted' => null,
            'wifi_password_expires_at' => null,
        ])->save();
    }

    private function ttlSeconds(): int
    {
        $ttl = config('genieacs.password_replay_ttl_seconds', 120);

        return is_numeric($ttl) ? max(1, (int) $ttl) : 120;
    }
}
