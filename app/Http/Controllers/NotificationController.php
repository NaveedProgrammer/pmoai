<?php

namespace App\Http\Controllers;

use App\Models\PmoNotification;
use App\Support\ProjectTabRedirect;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = PmoNotification::with('project')->where('user_id', auth()->id());
        if ($request->filled('read')) {
            $query->where('is_read', $request->read === '1');
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        $notifications = $query->latest()->paginate(25)->withQueryString();
        $unread = PmoNotification::where('user_id', auth()->id())->where('is_read', false)->count();

        return view('notifications.index', compact('notifications', 'unread'));
    }

    public function markRead(Request $request, PmoNotification $notification)
    {
        if ((int) $notification->user_id !== (int) auth()->id()) {
            abort(403);
        }
        $notification->update(['is_read' => true, 'read_at' => now()]);

        return ProjectTabRedirect::afterProjectAction($notification->project_id, $request);
    }

    public function markAllRead()
    {
        PmoNotification::where('user_id', auth()->id())->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}