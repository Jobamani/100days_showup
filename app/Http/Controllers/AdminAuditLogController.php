<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', Rule::enum(AuditAction::class)],
        ]);

        $logs = AuditLog::query()
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->latest()
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', compact('logs'));
    }
}