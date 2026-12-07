<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function readAll(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user('admin'));

        return back()->with('success', 'All notifications marked as read.');
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        return redirect($this->notifications->open($request->user('admin'), $id));
    }
}
