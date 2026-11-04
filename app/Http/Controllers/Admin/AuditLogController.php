<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Display a listing of system audit logs.
     */
    public function index(Request $request): Response
    {
        $query = AuditLog::query()
            ->with(['user:id,name,email']);

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(25)->withQueryString();

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => $request->only(['action']),
        ]);
    }
}
