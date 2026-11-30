<?php

namespace App\Observers;

use App\Models\Recours;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecoursObserver
{
    /**
     * Après une modification du statut du recours.
     */
    public function updated(Recours $recours): void
    {
        if (!$recours->wasChanged('status')) {
            return;
        }

        $this->sendNotification($recours);
    }

    /**
     * Notifier uniquement l'étudiant concerné.
     */
    private function sendNotification(Recours $recours): void
    {
        try {
            $statusLabels = [
                'draft' => 'Brouillon',
                'submitted' => 'Soumis',
                'under_review' => 'En cours d’examen',
                'decided' => 'Une décision a été rendue',
            ];

            $status = $statusLabels[$recours->status]
                ?? 'Statut mis à jour';

            app(NotificationService::class)->send([
                'title' => 'Mise à jour de votre recours',

                'body' => 'Votre recours a été mis à jour : ' . $status . '.',

                'category' => 'recours',

                'audience_type' => 'individual',

                'user_ids' => [$recours->user_id],

                'academic_year_id' => $recours->academic_year_id,

                'source_type' => Recours::class,

                'source_id' => $recours->id,
            ]);

            Log::info('Notification de recours créée', [
                'recours_id' => $recours->id,
                'user_id' => $recours->user_id,
                'status' => $recours->status,
            ]);

        } catch (Throwable $e) {
            Log::error('Erreur notification recours', [
                'recours_id' => $recours->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
