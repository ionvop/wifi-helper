<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RouterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRouterRequest;
use App\Http\Requests\Admin\UpdateRouterRequest;
use App\Models\Router;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RouterController extends Controller
{
    /**
     * List and search routers.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(RouterStatus::class)],
        ]);

        $query = Router::query()->with('user')->latestFirst();

        if (isset($filters['q'])) {
            $search = $filters['q'];

            $query->where(function (Builder $query) use ($search): void {
                $query->whereAny(
                    ['genieacs_device_id', 'serial_number', 'mac_address', 'manufacturer', 'model'],
                    'like',
                    '%'.$search.'%',
                )->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                    $userQuery->whereAny(
                        ['name', 'username', 'isp_customer_id'],
                        'like',
                        '%'.$search.'%',
                    );
                });
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('admin.routers.index', [
            'routers' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => RouterStatus::cases(),
        ]);
    }

    /**
     * Show the router creation form.
     */
    public function create(): View
    {
        return view('admin.routers.form', [
            'router' => null,
            'customers' => $this->customerOptions(),
            'statuses' => RouterStatus::cases(),
        ]);
    }

    /**
     * Create a router assigned to a customer.
     */
    public function store(StoreRouterRequest $request, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $router = DB::transaction(function () use ($request, $admin, $auditLogger): Router {
            $router = Router::create($request->validated());

            $auditLogger->record($admin, 'router.created', $router, [
                'user_id' => $router->user_id,
                'genieacs_device_id' => $router->genieacs_device_id,
                'serial_number' => $router->serial_number,
                'mac_address' => $router->mac_address,
                'manufacturer' => $router->manufacturer,
                'model' => $router->model,
                'firmware_version' => $router->firmware_version,
                'status' => $router->status->value,
            ]);

            return $router;
        });

        return redirect()
            ->route('admin.routers.edit', $router)
            ->with('status', __('Router created.'));
    }

    /**
     * Show the router edit form.
     */
    public function edit(Router $router): View
    {
        $router->loadMissing('user');

        return view('admin.routers.form', [
            'router' => $router,
            'customers' => $this->customerOptions(),
            'statuses' => RouterStatus::cases(),
        ]);
    }

    /**
     * Update router metadata or reassign it to another customer.
     */
    public function update(UpdateRouterRequest $request, Router $router, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $fields = [
            'user_id',
            'genieacs_device_id',
            'serial_number',
            'mac_address',
            'manufacturer',
            'model',
            'firmware_version',
            'status',
        ];

        $before = $router->only($fields);

        DB::transaction(function () use ($request, $router, $admin, $auditLogger, $fields, $before): void {
            $router->update($request->validated());

            $changes = [];

            foreach ($fields as $field) {
                $old = $before[$field] ?? null;
                $new = $router->getAttribute($field);

                if ($old instanceof RouterStatus) {
                    $old = $old->value;
                }

                if ($new instanceof RouterStatus) {
                    $new = $new->value;
                }

                if ($old !== $new) {
                    $changes[$field] = ['from' => $old, 'to' => $new];
                }
            }

            if ($changes === []) {
                return;
            }

            $action = array_key_exists('user_id', $changes) ? 'router.reassigned' : 'router.updated';

            $auditLogger->record($admin, $action, $router, $changes);
        });

        return redirect()
            ->route('admin.routers.edit', $router)
            ->with('status', __('Router updated.'));
    }

    /**
     * Get the customer options for router ownership.
     *
     * @return Collection<int, User>
     */
    private function customerOptions(): Collection
    {
        return User::customers()->orderBy('name')->get(['id', 'name', 'username', 'isp_customer_id']);
    }
}
