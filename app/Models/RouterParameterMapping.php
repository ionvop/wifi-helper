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
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['manufacturer', 'model', 'firmware_version', 'data_model', 'ssid_parameter', 'password_parameter', 'enabled'])]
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
