<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HubNotificationRecipient;

class HubNotificationController extends Controller
{
    /**
     * Récupérer les notifications de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->hubNotifications()
            ->with('notification')
            ->whereHas('notification', function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('scheduled_at')
                      ->orWhere('scheduled_at', '<=', now());
                })->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                });
            })
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Nombre de notifications non lues.
     */
    public function unreadCount(Request $request)
    {
        $count = $request->user()
            ->hubNotifications()
            ->whereNull('read_at')
            ->whereHas('notification', function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('scheduled_at')
                      ->orWhere('scheduled_at', '<=', now());
                })->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                });
            })
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $count,
        ]);
    }

    /**
     * Marquer une notification comme lue.
     *
     * $recipientId correspond à l'identifiant de la ligne
     * dans hub_notification_recipients.
     */
    public function markAsRead(Request $request, $recipientId)
    {
        $recipient = $request->user()
            ->hubNotifications()
            ->where('id', $recipientId)
            ->firstOrFail();

        if (!$recipient->read_at) {
            $recipient->update([
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marquée comme lue.',
        ]);
    }

    /**
     * Marquer toutes les notifications comme lues.
     */
    public function markAllAsRead(Request $request)
    {
        $updated = $request->user()
            ->hubNotifications()
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Toutes les notifications ont été marquées comme lues.',
            'updated_count' => $updated,
        ]);
    }

    /**
     * Consulter une notification précise.
     */
    public function show(Request $request, $recipientId)
    {
        $recipient = $request->user()
            ->hubNotifications()
            ->with('notification')
            ->where('id', $recipientId)
            ->firstOrFail();

        if (
            !$recipient->notification ||
            ($recipient->notification->scheduled_at &&
             $recipient->notification->scheduled_at->isFuture()) ||
            ($recipient->notification->expires_at &&
             $recipient->notification->expires_at->isPast())
        ) {
            abort(404);
        }

        return response()->json([
            'success' => true,
            'data' => $recipient,
        ]);
    }
}
