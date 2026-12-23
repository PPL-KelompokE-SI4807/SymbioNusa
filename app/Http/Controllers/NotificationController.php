<?php

namespace App\Http\Controllers;

use App\Services\Notification\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $this->notifications->inbox((int) $request->user()->id_user),
        ]);
    }

    public function read(Request $request, int $notification): RedirectResponse
    {
        $this->notifications->markRead((int) $request->user()->id_user, $notification);

        return redirect()->route('notifications.index', ['page' => max(1, $request->integer('page', 1))]);
    }
}
