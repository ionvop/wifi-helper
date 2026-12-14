<?php

namespace App\Models;

use App\Enums\WifiRequestStatus;
use Database\Factories\WifiChangeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $router_id
 * @property int $user_id
 * @property string|null $genieacs_task_id
 * @property string|null $requested_ssid
 * @property WifiRequestStatus $status
 * @property string|null $error_message
 * @property string|null $wifi_password_encrypted
 * @property Carbon|null $wifi_password_expires_at
 * @property int $attempts
 * @property string|null $idempotency_key
 * @property Carbon|null $submitted_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Router $router
 * @property-read User $user
 */
#[Fillable(['router_id', 'user_id', 'genieacs_task_id', 'requested_ssid', 'status', 'error_message', 'attempts', 'idempotency_key', 'submitted_at', 'completed_at'])]
#[Hidden(['wifi_password_encrypted', 'wifi_password_expires_at'])]
class WifiChangeRequest extends Model
{
    /**
     * The columns that are safe to expose to customers.
     *
     * @var list<string>
     */
    public const SAFE_COLUMNS = [
        'id',
        'router_id',
        'user_id',
        'requested_ssid',
        'status',
        'error_message',
        'submitted_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    /** @use HasFactory<WifiChangeRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WifiRequestStatus::class,
            'wifi_password_encrypted' => 'encrypted',
            'wifi_password_expires_at' => 'datetime',
            'attempts' => 'integer',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the router being configured.
     *
     * @return BelongsTo<Router, $this>
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    /**
     * Get the customer who submitted the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * Scope a query to requests that have not reached a terminal state.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', [
            WifiRequestStatus::Pending->value,
            WifiRequestStatus::Processing->value,
        ]);
    }

    /**
     * Scope a query to newest requests first with a stable tie-breaker.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
