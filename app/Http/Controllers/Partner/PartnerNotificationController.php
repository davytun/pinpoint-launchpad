<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in partner user's own notifications. Reads only from their own notification feed.
 */
class PartnerNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        return Inertia::render('Partner/Notifications/Index', [
            'notifications' => $user->notifications()->latest()->limit(50)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notification',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['destination_url'] ?? null,
                'read' => $n->read_at !== null,
                'at' => $n->created_at->format('d M Y, H:i'),
            ])->values(),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user('partner')->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user('partner')->unreadNotifications->markAsRead();

        return back();
    }
}
