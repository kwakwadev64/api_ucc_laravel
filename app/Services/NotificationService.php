<?php

namespace App\Services;

use App\Models\User;
use App\Models\HubNotification;
use App\Models\HubNotificationRecipient;
use App\Jobs\SendExpoPushNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificationService
{
    /**
     * Créer une notification et enregistrer ses destinataires.
     */
    public function send(array $data): HubNotification
    {
        return DB::transaction(function () use ($data) {

            // 1. Identifier les destinataires
            $users = $this->getRecipients($data);

            if ($users->isEmpty()) {
                throw ValidationException::withMessages([
                    'recipients' => 'Aucun utilisateur correspondant à cette cible.',
                ]);
            }

            // 2. Créer la notification principale
            $notification = HubNotification::create([
                'title' => $data['title'],
                'body' => $data['body'],
                'category' => $data['category'] ?? 'general',
                'audience_type' => $data['audience_type'],
                'data' => $data['data'] ?? null,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'created_by' => $data['created_by'] ?? null,
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
            ]);

            // 3. Enregistrer les destinataires par lots
            $users->chunk(500)->each(function ($chunk) use ($notification) {

                $recipients = $chunk->map(function ($user) use ($notification) {
                    return [
                        'hub_notification_id' => $notification->id,
                        'user_id' => $user->id,
                        'push_status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->all();

                DB::table('hub_notification_recipients')->insert($recipients);
            });

            // 4. Déclencher les Jobs uniquement après validation
            // de la transaction en base de données.

DB::afterCommit(function () use ($notification) {

    // Les notifications programmées seront traitées
    // automatiquement par la commande planifiée.
    if (
        $notification->scheduled_at &&
        $notification->scheduled_at->isFuture()
    ) {
        return;
    }

    HubNotificationRecipient::query()
        ->where('hub_notification_id', $notification->id)
        ->where('push_status', 'pending')
        ->chunkById(500, function ($recipients) {

            foreach ($recipients as $recipient) {

                // Réserver le destinataire avant de créer le Job.
                $claimed = HubNotificationRecipient::query()
                    ->whereKey($recipient->id)
                    ->where('push_status', 'pending')
                    ->update([
                        'push_status' => 'queued',
                    ]);

                if (!$claimed) {
                    continue;
                }

                SendExpoPushNotification::dispatch($recipient->id)
                    ->onQueue('default');
            }
        });
});


            return $notification;
        });
    }

    /**
     * Déterminer les destinataires selon le ciblage.
     */
    private function getRecipients(array $data)
    {
        $query = User::query()
            ->where('is_active', true)
            ->where('role', 'student');

        switch ($data['audience_type']) {

            // Un ou plusieurs utilisateurs
            case 'individual':

                $userIds = $data['user_ids'] ?? [];

                if (empty($userIds)) {
                    throw ValidationException::withMessages([
                        'user_ids' => 'Veuillez sélectionner au moins un utilisateur.',
                    ]);
                }

                $query->whereIn('id', $userIds);
                break;

            // Une ou plusieurs promotions
            case 'promotion':

                $promotionIds = $data['promotion_ids'] ?? [];

                if (empty($promotionIds)) {
                    throw ValidationException::withMessages([
                        'promotion_ids' => 'Veuillez sélectionner au moins une promotion.',
                    ]);
                }

                $query->whereIn('promotion_id', $promotionIds);
                break;

            // Une faculté
            case 'faculty':

                if (empty($data['faculty_id'])) {
                    throw ValidationException::withMessages([
                        'faculty_id' => 'Veuillez sélectionner une faculté.',
                    ]);
                }

                $query->where('faculty_id', $data['faculty_id']);
                break;

            // Tous les étudiants actifs
            case 'general':
                break;

            default:
                throw ValidationException::withMessages([
                    'audience_type' => 'Type de ciblage invalide.',
                ]);
        }

        // Filtrage facultatif par année académique
        if (!empty($data['academic_year_id'])) {
            $query->where('academic_year_id', $data['academic_year_id']);
        }

        return $query->select('id')->get();
    }
}
