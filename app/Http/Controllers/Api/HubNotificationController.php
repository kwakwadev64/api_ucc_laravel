<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HubNotificationRecipient;
use App\Services\AuditTrail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HubNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->response([
            'success' => true,
            'data' => $this->visibleRecipients($request)->with('notification')->latest()->paginate(20),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->response([
            'success' => true,
            'unread_count' => $this->visibleRecipients($request)->whereNull('read_at')->count(),
        ]);
    }

    public function markAsRead(Request $request, string $recipientId): JsonResponse
    {
        $recipient = $this->visibleRecipients($request)->whereKey($recipientId);
        $record = $recipient->firstOrFail(['id']);
        $updated = $recipient->whereNull('read_at')->update(['read_at' => now()]);
        app(AuditTrail::class)->batch('notification.mark_read', $record, $updated);

        return $this->response([
            'success' => true,
            'message' => 'Notification marquée comme lue.',
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $updated = $this->visibleRecipients($request)->whereNull('read_at')->update(['read_at' => now()]);
        app(AuditTrail::class)->batch('notification.mark_all_read', new HubNotificationRecipient, $updated);

        return $this->response([
            'success' => true,
            'message' => 'Toutes les notifications ont été marquées comme lues.',
            'updated_count' => $updated,
        ]);
    }

    public function show(Request $request, string $recipientId): JsonResponse
    {
        return $this->response([
            'success' => true,
            'data' => $this->visibleRecipients($request)->with('notification')->findOrFail($recipientId),
        ]);
    }

    private function visibleRecipients(Request $request): HasMany
    {
        $now = now();
        $recipients = $request->user()->hubNotifications();
        $recipients->whereHas('notification', fn ($query) => $query->visibleAt($now));

        return $recipients;
    }

    private function response(array $body): JsonResponse
    {
        return response()->json($body)->header('Cache-Control', 'private, no-store');
    }
}
