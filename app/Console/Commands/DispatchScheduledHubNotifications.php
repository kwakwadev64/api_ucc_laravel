<?php

namespace App\Console\Commands;

use App\Services\EnqueueHubNotifications;
use Illuminate\Console\Command;

class DispatchScheduledHubNotifications extends Command
{
    protected $signature = 'notifications:dispatch-scheduled';

    protected $description = 'Met en file les notifications arrivées à échéance ou en attente de reprise';

    public function handle(EnqueueHubNotifications $notifications): int
    {
        $total = $notifications->dispatch();
        $this->info("Notifications mises en file : {$total}");

        return self::SUCCESS;
    }
}
