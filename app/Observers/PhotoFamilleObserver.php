<?php

namespace App\Observers;

use App\Models\PhotoFamille;
use App\Services\NotificationService;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Log;
use Throwable;

class PhotoFamilleObserver
{
    public function created(PhotoFamille $photo): void
    {
        $this->invalidateCache($photo, countChanged: true);

        if ($photo->is_active) {
            $this->sendNotification($photo);
        }
    }

    public function updated(PhotoFamille $photo): void
    {
        $this->invalidateCache($photo);

        if (!$photo->is_active) {
            return;
        }

        if ($photo->wasChanged([
            'title',
            'description',
            'image_path',
            'faculty_id',
            'promotion_id',
            'academic_year_id',
            'is_active',
        ])) {
            $this->sendNotification($photo);
        }
    }

    public function deleted(PhotoFamille $photo): void
    {
        $this->invalidateCache($photo, countChanged: true);
    }

    private function invalidateCache(PhotoFamille $photo, bool $countChanged = false): void
    {
        $photo->getConnection()->afterCommit(function () use ($countChanged) {
            $cache = app(PublicCatalogCache::class);
            $cache->forget(PublicCatalogCache::FAMILY_PHOTOS);
            if ($countChanged) {
                $cache->forget(PublicCatalogCache::ACADEMIC_COUNTS);
            }
        });
    }

    private function sendNotification(PhotoFamille $photo): void
    {
        try {
            $data = [
                'title' => 'Nouvelle photo de famille',
                'body' => $photo->title
                    ? 'Une nouvelle photo de famille est disponible : ' . $photo->title
                    : 'Une nouvelle photo de famille est disponible sur FSI Hub.',
                'category' => 'personnel',
                'source_type' => PhotoFamille::class,
                'source_id' => $photo->id,
            ];

            if ($photo->promotion_id) {
                $data['audience_type'] = 'promotion';
                $data['promotion_ids'] = [$photo->promotion_id];
            } elseif ($photo->faculty_id) {
                $data['audience_type'] = 'faculty';
                $data['faculty_id'] = $photo->faculty_id;
            } else {
                Log::warning('Photo de famille sans faculté ni promotion', [
                    'photo_id' => $photo->id,
                ]);

                return;
            }

            if ($photo->academic_year_id) {
                $data['academic_year_id'] = $photo->academic_year_id;
            }

            app(NotificationService::class)->send($data);

        } catch (Throwable $e) {
            Log::error('Erreur notification photo de famille', [
                'photo_id' => $photo->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
