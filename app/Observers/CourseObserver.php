<?php

namespace App\Observers;

use App\Models\Course;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class CourseObserver
{
    /**
     * Après la création d'un cours.
     */
    public function created(Course $course): void
    {
        if ($course->is_published) {
            $this->sendNotification($course);
        }
    }

    /**
     * Après la modification d'un cours.
     */
    public function updated(Course $course): void
    {
        // Notification uniquement lorsqu'un cours non publié
        // devient publié. Une simple modification ne crée
        // pas une nouvelle notification.
        if (
            $course->wasChanged('is_published')
            && $course->is_published
        ) {
            $this->sendNotification($course);
        }
    }

    /**
     * Notifier les étudiants de la promotion concernée.
     */
    private function sendNotification(Course $course): void
    {
        try {
            app(NotificationService::class)->send([
                'title' => 'Nouveau cours : ' . $course->title,

                'body' => $course->description
                    ?: 'Un nouveau cours est disponible dans votre promotion.',

                'category' => 'cours',

                'audience_type' => 'promotion',

                'promotion_ids' => [$course->promotion_id],

                'academic_year_id' => $course->academic_year_id,

                'source_type' => Course::class,

                'source_id' => $course->id,

                'created_by' => $course->teacher_id,
            ]);

            Log::info('Notification de cours créée', [
                'course_id' => $course->id,
                'promotion_id' => $course->promotion_id,
            ]);

        } catch (Throwable $e) {
            Log::error('Erreur notification cours', [
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
