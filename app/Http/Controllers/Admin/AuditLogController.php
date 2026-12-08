<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;

/**
 * F5: halaman audit log admin — siapa melakukan apa, kapan, ke target mana.
 * Read-only + filter (aksi, admin, tanggal). Append-only di level model.
 */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $action = trim((string) $request->input('action', ''));
        $adminId = (int) $request->input('admin', 0);
        $from = $request->input('from');
        $to = $request->input('to');

        $logs = AdminAuditLog::with('admin')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', '%' . addcslashes($action, '%_\\') . '%'))
            ->when($adminId > 0, fn ($q) => $q->where('admin_id', $adminId))
            ->when(filled($from), fn ($q) => $q->where('created_at', '>=', $from . ' 00:00:00'))
            ->when(filled($to), fn ($q) => $q->where('created_at', '<=', $to . ' 23:59:59'))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $admins = \App\Models\User::where('role', 'super_admin')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.audit-log', compact('logs', 'admins', 'action', 'adminId', 'from', 'to'));
    }
}
