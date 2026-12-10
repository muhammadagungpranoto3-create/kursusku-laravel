<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UAS Project Akhir 16 - halaman Audit Log (hanya Admin, dibatasi di routes/web.php).
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'in:'.implode(',', ActivityLog::ACTIONS)],
            'module' => ['nullable', 'in:'.implode(',', ActivityLog::MODULES)],
            'user' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::query()
            ->with('user')
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['module'] ?? null, fn ($q, $v) => $q->where('module', $v))
            ->when($filters['user'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['date'] ?? null, fn ($q, $v) => $q->whereDate('created_at', $v))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Dropdown filter user: seluruh akun staff (Admin & Operator).
        $staff = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('admin.activity-logs.index', [
            'logs' => $logs,
            'staff' => $staff,
            'actions' => ActivityLog::ACTIONS,
            'modules' => ActivityLog::MODULES,
            'filters' => $filters,
        ]);
    }
}
