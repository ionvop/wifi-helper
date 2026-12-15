<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdminAuditLogger
{
    /**
     * Keys whose values must never be persisted in the audit log.
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'wifi_password_encrypted',
        'wifi_password_expires_at',
        'remember_token',
        'genieacs_password',
        'token',
        'api_key',
    ];

    /**
     * Record an administrative action.
     *
     * @param  array<string, mixed>  $changes
     */
    public function record(User $admin, string $action, Model $auditable, array $changes = []): AdminAuditLog
    {
        return AdminAuditLog::create([
            'admin_user_id' => $admin->getKey(),
            'action' => $action,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'changes' => $this->sanitize($changes),
            'ip_address' => $this->ipAddress(),
            'created_at' => now(),
        ]);
    }

    /**
     * Remove known secret keys at any nesting depth.
     *
     * @param  array<array-key, mixed>  $changes
     * @return array<array-key, mixed>
     */
    private function sanitize(array $changes): array
    {
        $sanitized = [];

        foreach ($changes as $key => $value) {
            if (is_string($key) && in_array(mb_strtolower($key), self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[redacted]';

                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $sanitized;
    }

    /**
     * Resolve the acting request's IP address, or null outside HTTP requests.
     */
    private function ipAddress(): ?string
    {
        if (app()->runningInConsole()) {
            return null;
        }

        return request()->ip();
    }
}
