<?php

namespace App\Models;

use App\Enums\RouterStatus;
use Database\Factories\RouterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $genieacs_device_id
 * @property string|null $serial_number
 * @property string|null $mac_address
 * @property string|null $manufacturer
 * @property string|null $model
 * @property string|null $firmware_version
 * @property RouterStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Collection<int, WifiChangeRequest> $wifiChangeRequests
 */
#[Fillable(['user_id', 'genieacs_device_id', 'serial_number', 'mac_address', 'manufacturer', 'model', 'firmware_version', 'status'])]
class Router extends Model
{
    /** @use HasFactory<RouterFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RouterStatus::class,
        ];
    }

    /**
     * Get the customer assigned to the router.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the Wi-Fi change requests for the router.
     *
     * @return HasMany<WifiChangeRequest, $this>
     */
    public function wifiChangeRequests(): HasMany
    {
        return $this->hasMany(WifiChangeRequest::class);
    }

    /**
     * Scope a query to a customer model or identifier.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function forUser(Builder $query, User|int $user): void
    {
        if ($user instanceof User) {
            $query->whereBelongsTo($user);

            return;
        }

        $query->where('user_id', $user);
    }

    /**
     * Scope a query to newest routers first with a stable tie-breaker.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
