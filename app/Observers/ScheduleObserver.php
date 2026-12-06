<?php

namespace App\Observers;

use App\Models\Schedule;
use App\Services\NotificationService;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ScheduleObserver
{
    public function deleted(Schedule $schedule): void
    {
        $this->invalidateCache($schedule);
    }

    private function invalidateCache(Schedule $schedule): void
    {
        $schedule->getConnection()->afterCommit(
            fn () => app(PublicCatalogCache::class)->forget(PublicCatalogCache::ACADEMIC_COUNTS)
        );
    }

    /**
     * Après la création d'un horaire.
     */
    public function created(Schedule $schedule): void
    {
        $this->invalidateCache($schedule);

        if ($schedule->is_active) {
            $this->sendNotification($schedule);
        }
    }

    /**
     * Après la modification d'un horaire.
     */
    public function updated(Schedule $schedule): void
    {
        // On ne notifie que si une information importante a changé.
        $importantChanges = [
            'title',
            'file_path',
            'faculty_id',
            'promotion_id',
            'academic_year_id',
            'is_active',
        ];

        if (
            $schedule->is_active &&
            $schedule->wasChanged($importantChanges)
        ) {
            $this->sendNotification($schedule);
        }
    }

    /**
     * Envoyer la notification aux étudiants concernés.
     */
    private function sendNotification(Schedule $schedule): void
    {
        try {
            $isPromotionSpecific = !is_null($schedule->promotion_id);

            $data = [
                'title' => 'Nouvel horaire : ' . $schedule->title,

                'body' => $isPromotionSpecific
                    ? 'Un nouvel horaire est disponible pour votre promotion.'
                    : 'Un nouvel horaire général est disponible pour votre faculté.',

                'category' => 'horaires',

                'audience_type' => $isPromotionSpecific
                    ? 'promotion'
                    : 'faculty',

                'academic_year_id' => $schedule->academic_year_id,

                'source_type' => Schedule::class,
                'source_id' => $schedule->id,

                'created_by' => $schedule->uploaded_by,
            ];

            if ($isPromotionSpecific) {
                $data['promotion_ids'] = [$schedule->promotion_id];
            } else {
                $data['faculty_id'] = $schedule->faculty_id;
            }

            app(NotificationService::class)->send($data);

            Log::info('Notification horaire créée', [
                'schedule_id' => $schedule->id,
                'audience_type' => $data['audience_type'],
            ]);

        } catch (Throwable $e) {
            Log::error('Erreur notification horaire', [
                'schedule_id' => $schedule->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
