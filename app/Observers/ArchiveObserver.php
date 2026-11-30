<?php

namespace App\Observers;

use App\Models\Archive;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class ArchiveObserver
{
    /**
     * Après l'ajout d'un document.
     */
    public function created(Archive $archive): void
    {
        $this->sendNotification($archive);
    }

    /**
     * Après le remplacement d'un document.
     */
    public function updated(Archive $archive): void
    {
        if (
            $archive->wasChanged([
                'name',
                'file_path',
                'type',
                'promotion_id',
                'semester',
                'year',
            ])
        ) {
            $this->sendNotification($archive);
        }
    }

    /**
     * Notifier les étudiants de la promotion concernée.
     */
    private function sendNotification(Archive $archive): void
    {
        try {
            if (!$archive->promotion_id) {
                Log::warning('Archive sans promotion : notification ignorée', [
                    'archive_id' => $archive->id,
                ]);

                return;
            }

            $typeLabels = [
                'exam' => 'Examen',
                'td_tp' => 'TD/TP',
                'interro' => 'Interrogation',
            ];

            $typeLabel = $typeLabels[$archive->type] ?? 'Document';

            app(NotificationService::class)->send([
                'title' => 'Nouveau document : ' . $archive->name,

                'body' => $typeLabel
                    . ' disponible pour votre promotion ('
                    . $archive->semester
                    . ').',

                'category' => 'documents',

                'audience_type' => 'promotion',

                'promotion_ids' => [$archive->promotion_id],

                'source_type' => Archive::class,

                'source_id' => $archive->id,

                'created_by' => $archive->uploaded_by,
            ]);

            Log::info('Notification de document créée', [
                'archive_id' => $archive->id,
                'promotion_id' => $archive->promotion_id,
            ]);

        } catch (Throwable $e) {
            Log::error('Erreur notification archive', [
                'archive_id' => $archive->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
