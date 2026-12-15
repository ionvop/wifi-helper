<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property string|null $isp_customer_id
 * @property string|null $username
 * @property AccountStatus|null $status
 * @property UserRole $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Router> $routers
 * @property-read Collection<int, WifiChangeRequest> $wifiChangeRequests
 */
#[Fillable(['name', 'email', 'password', 'isp_customer_id', 'username', 'status', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AccountStatus::class,
            'role' => UserRole::class,
        ];
    }

    /**
     * Determine whether the account is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Scope a query to customer accounts only.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function customers(Builder $query): void
    {
        $query->where('role', UserRole::Customer->value);
    }

    /**
     * Get the routers assigned to the user.
     *
     * @return HasMany<Router, $this>
     */
    public function routers(): HasMany
    {
        return $this->hasMany(Router::class);
    }

    /**
     * Get the Wi-Fi change requests submitted by the user.
     *
     * @return HasMany<WifiChangeRequest, $this>
     */
    public function wifiChangeRequests(): HasMany
    {
        return $this->hasMany(WifiChangeRequest::class);
    }
}
