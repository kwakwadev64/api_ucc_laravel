<?php

namespace App\Observers;

use App\Models\PromotionRequest;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class PromotionRequestObserver
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Demande de passage de promotion créée.
     */
    public function created(PromotionRequest $promotionRequest): void
    {
        $this->notifyStudent(
            $promotionRequest,
            'Demande de passage de promotion reçue',
            'Votre demande de passage de promotion a bien été reçue. Elle est en attente de traitement par l’administration.'
        );
    }

    /**
     * Statut de la demande modifié.
     */
    public function updated(PromotionRequest $promotionRequest): void
    {
        // Ne rien faire si le statut n'a pas changé.
        if (!$promotionRequest->wasChanged('status')) {
            return;
        }

        // Demande acceptée.
        if ($promotionRequest->status === 'approved') {
            $targetPromotion = $promotionRequest->targetPromotion;

            $promotionName = $targetPromotion?->name ?? 'votre nouvelle promotion';

            $this->notifyStudent(
                $promotionRequest,
                'Demande de passage acceptée',
                "Bonne nouvelle ! Votre demande de passage de promotion a été acceptée. Vous avez été affecté(e) à la promotion : {$promotionName}."
            );
        }

        // Demande rejetée.
        if ($promotionRequest->status === 'rejected') {
            $comment = $promotionRequest->admin_comment;

            $body = 'Votre demande de passage de promotion a été rejetée.';

            if (!empty($comment)) {
                $body .= " Motif : {$comment}";
            }

            $this->notifyStudent(
                $promotionRequest,
                'Demande de passage rejetée',
                $body
            );
        }
    }

    /**
     * Envoyer une notification à l'étudiant concerné.
     */
    private function notifyStudent(
        PromotionRequest $promotionRequest,
        string $title,
        string $body
    ): void {
        try {
            $this->notificationService->send([
                'title' => $title,
                'body' => $body,
                'category' => 'personnel',
                'audience_type' => 'individual',
                'user_ids' => [$promotionRequest->user_id],
                'source_type' => PromotionRequest::class,
                'source_id' => $promotionRequest->id,
                'data' => [
                    'type' => 'promotion_request',
                    'promotion_request_id' => $promotionRequest->id,
                    'status' => $promotionRequest->status,
                ],
            ]);
        } catch (Throwable $e) {
            // Une erreur de notification ne doit pas bloquer
            // la création ou le traitement de la demande.
            Log::error('Erreur lors de la notification de passage de promotion.', [
                'promotion_request_id' => $promotionRequest->id,
                'user_id' => $promotionRequest->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
