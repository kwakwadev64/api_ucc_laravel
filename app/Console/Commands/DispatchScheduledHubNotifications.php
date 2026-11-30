<?php

namespace App\Console\Commands;

use App\Jobs\SendExpoPushNotification;
use App\Models\HubNotificationRecipient;
use Illuminate\Console\Command;

class DispatchScheduledHubNotifications extends Command
{
    protected $signature = 'notifications:dispatch-scheduled';

    protected $description = 'Déclenche les notifications programmées arrivées à échéance';

    public function handle(): int
    {
        $total = 0;

        HubNotificationRecipient::query()
            ->where('push_status', 'pending')
            ->whereHas('notification', function ($query) {
                $query->whereNotNull('scheduled_at')
                    ->where('scheduled_at', '<=', now())
                    ->where(function ($query) {
                        $query->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    });
            })
            ->chunkById(500, function ($recipients) use (&$total) {
                foreach ($recipients as $recipient) {
                    // Réserver le destinataire pour éviter les doublons.
                    $claimed = HubNotificationRecipient::query()
                        ->whereKey($recipient->id)
                        ->where('push_status', 'pending')
                        ->update(['push_status' => 'queued']);

                    if (!$claimed) {
                        continue;
                    }

                    SendExpoPushNotification::dispatch($recipient->id)
                        ->onQueue('default');

                    $total++;
                }
            });

        $this->info("Notifications programmées déclenchées : {$total}");

        return self::SUCCESS;
    }
}
