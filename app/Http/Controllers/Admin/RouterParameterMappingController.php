<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRouterParameterMappingRequest;
use App\Http\Requests\Admin\UpdateRouterParameterMappingRequest;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouterParameterMappingController extends Controller
{
    /**
     * List and search router parameter mappings.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'enabled' => ['nullable', 'in:0,1'],
        ]);

        $query = RouterParameterMapping::query()->orderBy('manufacturer')->orderBy('model');

        if (isset($filters['q'])) {
            $query->whereAny(
                ['manufacturer', 'model', 'firmware_version', 'ssid_parameter', 'password_parameter'],
                'like',
                '%'.$filters['q'].'%',
            );
        }

        if (isset($filters['enabled'])) {
            $query->where('enabled', $filters['enabled'] === '1');
        }

        return view('admin.parameter-mappings.index', [
            'mappings' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    /**
     * Show the mapping creation form.
     */
    public function create(): View
    {
        return view('admin.parameter-mappings.form', [
            'mapping' => null,
        ]);
    }

    /**
     * Create a router parameter mapping.
     */
    public function store(StoreRouterParameterMappingRequest $request, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $mapping = DB::transaction(function () use ($request, $admin, $auditLogger): RouterParameterMapping {
            $mapping = RouterParameterMapping::create($request->validated());

            $auditLogger->record($admin, 'mapping.created', $mapping, [
                'manufacturer' => $mapping->manufacturer,
                'model' => $mapping->model,
                'firmware_version' => $mapping->firmware_version,
                'data_model' => $mapping->data_model,
                'ssid_parameter' => $mapping->ssid_parameter,
                'password_parameter' => $mapping->password_parameter,
                'ssid_min_length' => $mapping->ssid_min_length,
                'ssid_max_length' => $mapping->ssid_max_length,
                'ssid_pattern' => $mapping->ssid_pattern,
                'password_min_length' => $mapping->password_min_length,
                'password_max_length' => $mapping->password_max_length,
                'password_pattern' => $mapping->password_pattern,
                'enabled' => $mapping->enabled,
            ]);

            return $mapping;
        });

        return redirect()
            ->route('admin.mappings.edit', $mapping)
            ->with('status', __('Parameter mapping created.'));
    }

    /**
     * Show the mapping edit form.
     */
    public function edit(RouterParameterMapping $mapping): View
    {
        return view('admin.parameter-mappings.form', [
            'mapping' => $mapping,
        ]);
    }

    /**
     * Update a router parameter mapping.
     */
    public function update(
        UpdateRouterParameterMappingRequest $request,
        RouterParameterMapping $mapping,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $admin */
        $admin = $request->user();

        $fields = [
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
        ];

        $before = $mapping->only($fields);

        DB::transaction(function () use ($request, $mapping, $admin, $auditLogger, $fields, $before): void {
            $mapping->update($request->validated());

            $changes = [];

            foreach ($fields as $field) {
                $old = $before[$field] ?? null;
                $new = $mapping->getAttribute($field);

                if ($old !== $new) {
                    $changes[$field] = ['from' => $old, 'to' => $new];
                }
            }

            if ($changes !== []) {
                $auditLogger->record($admin, 'mapping.updated', $mapping, $changes);
            }
        });

        return redirect()
            ->route('admin.mappings.edit', $mapping)
            ->with('status', __('Parameter mapping updated.'));
    }

    /**
     * Enable or disable a mapping.
     */
    public function toggle(Request $request, RouterParameterMapping $mapping, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $previous = $mapping->enabled;

        DB::transaction(function () use ($mapping, $previous, $admin, $auditLogger): void {
            $mapping->update(['enabled' => ! $previous]);

            $auditLogger->record($admin, 'mapping.toggled', $mapping, [
                'enabled' => [
                    'from' => $previous,
                    'to' => $mapping->enabled,
                ],
            ]);
        });

        return back()->with(
            'status',
            $mapping->enabled ? __('Mapping enabled.') : __('Mapping disabled.'),
        );
    }
}
