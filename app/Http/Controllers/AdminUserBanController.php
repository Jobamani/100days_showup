<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AdminUserBanController extends Controller
{
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('unban', $user);

        if (! $user->isBanned()) {
            return back()->with('status', "{$user->name} is not banned.");
        }

        DB::transaction(function () use ($request, $user) {
            $user->forceFill(['banned_at' => null])->save();
            AuditLog::record($request->user(), AuditAction::UserUnbanned, ['target_user_id' => $user->id]);
        });

        return back()->with('status', "{$user->name} was unbanned.");
    }
}