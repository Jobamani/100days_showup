<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class AdminUserBanController extends Controller
{
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('unban', $user);

        $user->forceFill(['banned_at' => null])->save();

        return back()->with('status', "{$user->name} was unbanned.");
    }
}