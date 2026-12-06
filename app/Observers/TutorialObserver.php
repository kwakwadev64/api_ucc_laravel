<?php

namespace App\Observers;

use App\Models\Tutorial;
use App\Services\NotificationService;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Log;
use Throwable;

class TutorialObserver
{
    /**
     * Après l'ajout d'un tutoriel.
     */
    public function created(Tutorial $tutorial): void
    {
        // Invalider le cache.
        $this->invalidateCache($tutorial);

        // Envoyer la notification.
        $this->sendNotification($tutorial);
    }

    /**
     * Après la modification d'un tutoriel.
     */
    public function updated(Tutorial $tutorial): void
    {
        $this->invalidateCache($tutorial);
    }

    /**
     * Après la suppression d'un tutoriel.
     */
    public function deleted(Tutorial $tutorial): void
    {
        $this->invalidateCache($tutorial);
    }

    /**
     * Envoyer une notification à tous les étudiants actifs.
     */
    private function sendNotification(Tutorial $tutorial): void
    {
        try {
            app(NotificationService::class)->send([
                'title' => 'Nouveau tutoriel : ' . $tutorial->title,

                'body' => $tutorial->description
                    ?: 'Un nouveau tutoriel est disponible sur FSI Hub.',

                'category' => 'cours',

                'audience_type' => 'general',

                'source_type' => Tutorial::class,

                'source_id' => $tutorial->id,

                'data' => [
                    'youtube_video_id' => $tutorial->youtube_video_id,
                    'youtube_url' => $tutorial->youtube_url,
                ],
            ]);

            Log::info('Notification de tutoriel créée', [
                'tutorial_id' => $tutorial->id,
            ]);

        } catch (Throwable $e) {

            Log::error('Erreur notification tutoriel', [
                'tutorial_id' => $tutorial->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Invalider le cache Redis des tutoriels.
     */
    private function invalidateCache(Tutorial $tutorial): void
    {
        $tutorial->getConnection()->afterCommit(
            fn () => app(PublicCatalogCache::class)->forget(PublicCatalogCache::TUTORIALS)
        );
    }
}
