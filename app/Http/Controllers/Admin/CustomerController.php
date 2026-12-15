<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetCustomerPasswordRequest;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerStatusRequest;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * List and search customer accounts.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(AccountStatus::class)],
        ]);

        $query = User::customers()->orderBy('name');

        if (isset($filters['q'])) {
            $query->whereAny(
                ['name', 'email', 'username', 'isp_customer_id'],
                'like',
                '%'.$filters['q'].'%',
            );
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('admin.customers.index', [
            'customers' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => AccountStatus::cases(),
        ]);
    }

    /**
     * Show the customer creation form.
     */
    public function create(): View
    {
        return view('admin.customers.form', [
            'customer' => null,
            'statuses' => AccountStatus::cases(),
        ]);
    }

    /**
     * Create a customer account.
     */
    public function store(StoreCustomerRequest $request, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $data = $request->validated();
        $data['role'] = UserRole::Customer->value;

        $customer = DB::transaction(function () use ($data, $admin, $auditLogger): User {
            $customer = User::create($data);

            $auditLogger->record($admin, 'customer.created', $customer, [
                'name' => $customer->name,
                'email' => $customer->email,
                'username' => $customer->username,
                'isp_customer_id' => $customer->isp_customer_id,
                'status' => $customer->status?->value,
            ]);

            return $customer;
        });

        return redirect()
            ->route('admin.customers.edit', $customer)
            ->with('status', __('Customer created.'));
    }

    /**
     * Show the customer edit form.
     */
    public function edit(User $user): View
    {
        return view('admin.customers.form', [
            'customer' => $user,
            'statuses' => AccountStatus::cases(),
        ]);
    }

    /**
     * Update a customer's profile details.
     */
    public function update(UpdateCustomerRequest $request, User $user, AdminAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $fields = ['name', 'email', 'username', 'isp_customer_id', 'status'];
        $before = $user->only($fields);

        DB::transaction(function () use ($request, $user, $admin, $auditLogger, $fields, $before): void {
            $user->update($request->validated());

            $changes = [];

            foreach ($fields as $field) {
                $old = $before[$field] ?? null;
                $new = $user->getAttribute($field);

                if ($old instanceof AccountStatus) {
                    $old = $old->value;
                }

                if ($new instanceof AccountStatus) {
                    $new = $new->value;
                }

                if ($old !== $new) {
                    $changes[$field] = ['from' => $old, 'to' => $new];
                }
            }

            if ($changes !== []) {
                $auditLogger->record($admin, 'customer.updated', $user, $changes);
            }
        });

        return redirect()
            ->route('admin.customers.edit', $user)
            ->with('status', __('Customer updated.'));
    }

    /**
     * Change a customer's account status.
     */
    public function updateStatus(
        UpdateCustomerStatusRequest $request,
        User $user,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $admin */
        $admin = $request->user();

        $status = AccountStatus::from((string) $request->validated('status'));
        $previous = $user->status;

        if ($previous === $status) {
            return back()->with('status', __('The account status is unchanged.'));
        }

        DB::transaction(function () use ($user, $status, $previous, $admin, $auditLogger): void {
            $user->update(['status' => $status]);

            $auditLogger->record($admin, 'customer.status_changed', $user, [
                'status' => [
                    'from' => $previous?->value,
                    'to' => $status->value,
                ],
            ]);
        });

        return back()->with('status', __('Account status updated.'));
    }

    /**
     * Set a new temporary password for a customer.
     */
    public function resetPassword(
        ResetCustomerPasswordRequest $request,
        User $user,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($request, $user, $admin, $auditLogger): void {
            $user->update(['password' => (string) $request->validated('password')]);

            $auditLogger->record($admin, 'customer.password_reset', $user);
        });

        return redirect()
            ->route('admin.customers.edit', $user)
            ->with('status', __('Password reset. Share the new password through your secure channel.'));
    }
}
