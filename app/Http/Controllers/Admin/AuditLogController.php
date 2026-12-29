<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only views. There are deliberately no edit or delete actions for logs. */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->latest('created_at')->latest('id');
        foreach (['module', 'action'] as $field) {
            if ($value = $request->query($field)) {
                $query->where($field, $value);
            }
        }
        if ($from = $request->date('from')) {
            $query->where('created_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(40)->withQueryString(),
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        return view('admin.audit.show', ['log' => $auditLog->load('user')]);
    }

    public function logins(Request $request): View
    {
        $query = LoginLog::with('user')->latest('created_at')->latest('id');
        if (in_array($request->query('portal'), ['admin', 'retailer'], true)) {
            $query->where('portal', $request->query('portal'));
        }
        if ($event = $request->query('event')) {
            $query->where('event', $event);
        }
        if ($search = trim((string) $request->query('search'))) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('username', 'like', $like)->orWhere('ip_address', 'like', $like));
        }

        return view('admin.audit.logins', ['logs' => $query->paginate(40)->withQueryString()]);
    }
}
