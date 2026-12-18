<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InboxNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->inbox();
        if ($request->boolean('count_only')) {
            return response()->json(['unread' => (clone $q)->whereNull('read_at')->count()]);
        }

        return $q->with('incident:id,public_id,number')->latest()->paginate(25)->through(fn (InboxNotification $n) => [
            'id' => $n->public_id, 'type' => $n->type, 'label' => $n->label(), 'read' => (bool) $n->read_at,
            'incident' => $n->incident?->number, 'created_at' => $n->created_at->toIso8601String(),
        ]);
    }

    /** Oznaczenie jako przeczytane nie zmienia statusu zgłoszenia (F-13). */
    public function read(Request $request, InboxNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->forceFill(['read_at' => $notification->read_at ?? now()])->save();

        return response()->noContent();
    }

    /** Kliknięcie sprawdza aktualne uprawnienia do zgłoszenia (F-13). */
    public function open(Request $request, InboxNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->forceFill(['read_at' => $notification->read_at ?? now()])->save();
        $incident = $notification->incident;
        if (! $incident || ! $incident->isVisibleTo($request->user())) {
            return redirect()->route('notifications.index')->with('status', 'Nie masz już dostępu do tego zgłoszenia.');
        }

        return redirect()->route('incidents.show', $incident);
    }
}
