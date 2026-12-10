<?php

namespace App\Services;

use App\Models\Router;
use App\Models\RouterParameterMapping;

class RouterService
{
    /**
     * Resolve the enabled parameter mapping for a router, with a firmware fallback.
     */
    public function resolveMapping(Router $router): ?RouterParameterMapping
    {
        $manufacturer = $router->manufacturer;
        $model = $router->model;

        if (! is_string($manufacturer) || trim($manufacturer) === ''
            || ! is_string($model) || trim($model) === '') {
            return null;
        }

        $query = RouterParameterMapping::forDevice($manufacturer, $model, $router->firmware_version);

        return $query->orderByRaw('firmware_version IS NULL ASC')
            ->orderByDesc('id')
            ->first();
    }
}
