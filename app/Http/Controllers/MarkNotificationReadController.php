<?php

namespace App\Http\Controllers;

use App\Support\InboxLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarkNotificationReadController extends Controller
{
    public function __invoke(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();

        // scoped to the owner: someone else's id is a 404, never a 403
        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        $notification->markAsRead();
        $user->forgetUnreadInboxCount();

        return redirect(InboxLink::for($notification) ?? route('inbox.index'));
    }
}