<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * List administrative audit log entries.
     */
    public function index(Request $request): View
    {
        $toRules = ['nullable', 'date'];

        if ($request->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        $filters = $request->validate([
            'admin_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => $toRules,
        ]);

        $query = AdminAuditLog::query()
            ->with('admin')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (isset($filters['admin_user_id'])) {
            $query->where('admin_user_id', $filters['admin_user_id']);
        }

        if (isset($filters['action'])) {
            $query->where('action', 'like', '%'.$filters['action'].'%');
        }

        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
            'admins' => User::query()
                ->where('role', UserRole::Admin->value)
                ->orderBy('name')
                ->get(['id', 'name', 'username']),
        ]);
    }
}
