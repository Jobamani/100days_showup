<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('inbox.index', [
            'notifications' => $user->notifications()->paginate(15),
            'unread' => $user->unreadInboxCount(),
        ]);
    }
}