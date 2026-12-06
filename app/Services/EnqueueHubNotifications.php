<?php

namespace App\Services;

use App\Jobs\SendExpoPushNotification;
use App\Models\HubNotificationRecipient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\Queue;
use LogicException;

class EnqueueHubNotifications
{
    public function dispatch(?int $notificationId = null): int
    {
        $connection = (new HubNotificationRecipient)->getConnection();
        $queue = Queue::connection('database');

        if (!$queue instanceof DatabaseQueue || $queue->getDatabase() !== $connection) {
            throw new LogicException('La file de notifications doit partager la connexion SQL des destinataires.');
        }

        $pending = HubNotificationRecipient::query()->where('push_status', 'pending');

        if ($notificationId !== null) {
            $pending->where('hub_notification_id', $notificationId);
        }

        $now = now();
        $skipped = (clone $pending)
            ->whereHas('notification', fn (Builder $query) => $query->where('expires_at', '<=', $now))
            ->update(['push_status' => 'skipped']);
        app(AuditTrail::class)->batch('notification.skip_expired', new HubNotificationRecipient, $skipped);

        $due = $pending->whereHas('notification', fn (Builder $query) => $query->visibleAt($now));

        $total = 0;

        $due->select('id')->chunkById(200, function ($recipients) use ($due, $queue, $connection, &$total) {
            $total += $connection->transaction(function () use ($due, $recipients, $queue) {
                $ids = (clone $due)->whereKey($recipients->modelKeys())->orderBy('id')->lockForUpdate()->pluck('id');

                if ($ids->isEmpty()) {
                    return 0;
                }

                HubNotificationRecipient::whereKey($ids->all())->update(['push_status' => 'queued']);

                $jobs = $ids->map(fn (int $id) => new SendExpoPushNotification($id))->all();

                if (!$queue->bulk($jobs, '', 'default')) {
                    throw new LogicException('L’écriture des jobs de notification a échoué.');
                }

                app(AuditTrail::class)->batch('notification.queue_recipients', new HubNotificationRecipient, $ids->count());

                return $ids->count();
            }, 3);
        });

        return $total;
    }
}
