<?php

namespace App\Observers;

use App\Models\PassPromotion;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class PassPromotionObserver
{
    public function created(PassPromotion $passPromotion): void
    {
        $this->sendNotification($passPromotion, 'créée');
    }

    public function updated(PassPromotion $passPromotion): void
    {
        if ($passPromotion->wasChanged([
            'promotion_actuelle',
            'promotion_visée',
        ])) {
            $this->sendNotification($passPromotion, 'mise à jour');
        }
    }

    private function sendNotification(
        PassPromotion $passPromotion,
        string $action
    ): void {
        try {
            app(NotificationService::class)->send([
                'title' => 'Demande de passage de promotion',
                'body' => 'Votre demande de passage de promotion a été ' . $action . '.',
                'category' => 'personnel',
                'audience_type' => 'individual',
                'user_ids' => [$passPromotion->user_id],
                'source_type' => PassPromotion::class,
                'source_id' => $passPromotion->id,
            ]);

            Log::info('Notification PassPromotion créée', [
                'pass_promotion_id' => $passPromotion->id,
                'user_id' => $passPromotion->user_id,
            ]);

        } catch (Throwable $e) {
            Log::error('Erreur notification PassPromotion', [
                'pass_promotion_id' => $passPromotion->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
