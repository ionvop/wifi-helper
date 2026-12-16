<?php

namespace App\Models;

use Database\Factories\RouterParameterMappingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $manufacturer
 * @property string $model
 * @property string|null $firmware_version
 * @property string $data_model
 * @property string $ssid_parameter
 * @property string $password_parameter
 * @property int $ssid_min_length
 * @property int $ssid_max_length
 * @property string|null $ssid_pattern
 * @property int $password_min_length
 * @property int $password_max_length
 * @property string|null $password_pattern
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'manufacturer',
    'model',
    'firmware_version',
    'data_model',
    'ssid_parameter',
    'password_parameter',
    'ssid_min_length',
    'ssid_max_length',
    'ssid_pattern',
    'password_min_length',
    'password_max_length',
    'password_pattern',
    'enabled',
])]
class RouterParameterMapping extends Model
{
    /** @use HasFactory<RouterParameterMappingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ssid_min_length' => 'integer',
            'ssid_max_length' => 'integer',
            'password_min_length' => 'integer',
            'password_max_length' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * Scope a query to enabled mappings for a device, with a firmware fallback.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function forDevice(
        Builder $query,
        string $manufacturer,
        string $model,
        ?string $firmwareVersion = null,
    ): void {
        $query->where('manufacturer', $manufacturer)
            ->where('model', $model)
            ->where('enabled', true)
            ->where(function (Builder $query) use ($firmwareVersion): void {
                $query->where('firmware_version', $firmwareVersion);

                if ($firmwareVersion !== null) {
                    $query->orWhereNull('firmware_version');
                }
            });
    }
}
