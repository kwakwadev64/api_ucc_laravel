<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use App\Models\HubNotificationRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendExpoPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Nombre de tentatives en cas d'échec temporaire
    public int $tries = 3;

    // Délai entre les tentatives
    public array $backoff = [10, 30, 60];

    public int $timeout = 60;

    /**
     * Identifiant du destinataire de la notification.
     */
    public function __construct(
        public int $recipientId
    ) {}

    /**
     * Exécution du traitement en arrière-plan.
     */
    public function handle(): void
    {
        $recipient = HubNotificationRecipient::with([
            'notification',
            'user',
        ])->find($this->recipientId);

        if (!$recipient || !$recipient->notification || !$recipient->user) {
            return;
        }

        // Ne pas envoyer une notification expirée ou programmée dans le futur.
        $notification = $recipient->notification;

        if (
            ($notification->scheduled_at &&
                $notification->scheduled_at->isFuture()) ||
            ($notification->expires_at &&
                $notification->expires_at->isPast())
        ) {
            $recipient->update(['push_status' => 'skipped']);
            return;
        }

        // Vérifier si l'utilisateur autorise les notifications push
        $preference = $recipient->user
            ->notificationPreferences()
            ->where('category', $notification->category)
            ->first();

        if ($preference && !$preference->push_enabled) {
            $recipient->update(['push_status' => 'skipped']);
            return;
        }

        // Récupérer les appareils actifs de l'utilisateur
        $devices = DeviceToken::where('user_id', $recipient->user_id)
            ->where('is_active', true)
            ->get();

        if ($devices->isEmpty()) {
            $recipient->update(['push_status' => 'skipped']);
            return;
        }

        $successCount = 0;
        $errors = [];
        $data = (object) [
            ...($notification->data ?? []),
            'recipient_id' => $recipient->id,
        ];

        // Expo accepte jusqu'à 100 messages par requête.
        foreach ($devices->chunk(100) as $chunk) {

            $messages = $chunk->map(function ($device) use ($notification, $data) {
                return [
                    'to' => $device->expo_push_token,
                    'title' => $notification->title,
                    'body' => $notification->body,
                    'sound' => 'default',
                    'priority' => 'high',
                    'channelId' => 'default',
                    'data' => $data,
                ];
            })->values()->all();

            $response = Http::timeout(20)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            // Une erreur temporaire doit permettre une nouvelle tentative.
            if ($response->status() === 429 || $response->serverError()) {
                throw new \RuntimeException(
                    'Erreur temporaire Expo : HTTP ' . $response->status()
                );
            }

            if (!$response->successful()) {
                throw new \RuntimeException(
                    'Erreur Expo : ' . $response->body()
                );
            }

            $tickets = $response->json('data', []);

            foreach ($chunk->values() as $index => $device) {

                $ticket = $tickets[$index] ?? null;

                if (($ticket['status'] ?? null) === 'ok') {
                    $successCount++;

                    $device->update([
                        'last_used_at' => now(),
                    ]);

                    continue;
                }

                $error = $ticket['details']['error']
                    ?? $ticket['message']
                    ?? 'Erreur inconnue Expo';

                $errors[] = $device->platform . ': ' . $error;

                // Expo indique que ce token n'est plus enregistré.
                if ($error === 'DeviceNotRegistered') {
                    $device->update([
                        'is_active' => false,
                    ]);
                }
            }
        }

        // Mettre à jour le statut global du destinataire.
        if ($successCount > 0) {
            $recipient->update([
                'push_status' => 'sent',
                'push_sent_at' => now(),
                'push_error' => !empty($errors)
                    ? implode('; ', $errors)
                    : null,
            ]);
        } else {
            $recipient->update([
                'push_status' => 'failed',
                'push_error' => implode('; ', $errors)
                    ?: 'Aucun appareil n’a accepté la notification.',
            ]);
        }
    }

    /**
     * Appelé après l'épuisement des tentatives.
     */
    public function failed(?Throwable $exception): void
    {
        HubNotificationRecipient::where('id', $this->recipientId)
            ->update([
                'push_status' => 'failed',
                'push_error' => $exception?->getMessage()
                    ?? 'Échec définitif de l’envoi Expo.',
            ]);

        Log::error('Échec définitif de notification Expo', [
            'recipient_id' => $this->recipientId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
