<?php

namespace App\Observers;

use App\Models\Actualite;
use App\Services\NotificationService;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Cloudinary\Cloudinary;
use Throwable;

class ActualiteObserver
{
    public function deleted(Actualite $actualite): void
    {
        $this->invalidateCache($actualite);
    }

    private function invalidateCache(Actualite $actualite): void
    {
        $actualite->getConnection()->afterCommit(
            fn () => app(PublicCatalogCache::class)->forget(PublicCatalogCache::NEWS)
        );
    }

    /**
     * Traitement après la création d'une actualité.
     */
    public function created(Actualite $actualite): void
    {
        // Générer la miniature.
        $this->generateThumbnail($actualite);
        $this->invalidateCache($actualite);

        // Notifier uniquement si l'actualité est publiée.
        if ($actualite->is_published) {
            $this->sendNotification($actualite);
        }
    }

    /**
     * Traitement après la modification d'une actualité.
     */
    public function updated(Actualite $actualite): void
    {
        // Mémoriser les changements avant updateQuietly().
        $mediaChanged = $actualite->wasChanged('image_url');

        $becamePublished =
            $actualite->wasChanged('is_published')
            && $actualite->is_published;

        // Régénérer la miniature si le média a changé.
        if ($mediaChanged) {
            $this->generateThumbnail($actualite);
        }

        $this->invalidateCache($actualite);

        // Notifier uniquement lors du passage
        // d'une actualité non publiée à publiée.
        if ($becamePublished) {
            $this->sendNotification($actualite);
        }
    }

    /**
     * Envoyer une notification à tous les étudiants actifs.
     */
    private function sendNotification(
        Actualite $actualite
    ): void {

        try {
            app(NotificationService::class)->send([
                'title' => 'Nouvelle actualité : '
                    . $actualite->titre,

                'body' => $actualite->description,

                'category' => 'actualites',

                'audience_type' => 'general',

                'source_type' => Actualite::class,

                'source_id' => $actualite->id,
            ]);

            Log::info('Notification d’actualité créée', [
                'actualite_id' => $actualite->id,
            ]);

        } catch (Throwable $e) {

            Log::error('Erreur notification actualité', [
                'actualite_id' => $actualite->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Détecter le média et générer sa miniature.
     */
    private function generateThumbnail(
        Actualite $actualite
    ): void {

        try {
            $disk = Storage::disk('public');

            $media = $actualite->image_url;

            // Vérifier que le fichier existe.
            if (!$media || !$disk->exists($media)) {

                Log::warning(
                    'Média introuvable pour une actualité',
                    [
                        'actualite_id' => $actualite->id,
                        'media' => $media,
                    ]
                );

                return;
            }

            // Récupérer le type MIME.
            $mimeType = $disk->mimeType($media);

            /*
            |--------------------------------------------------------------------------
            | CAS 1 : IMAGE
            |--------------------------------------------------------------------------
            */

            if (str_starts_with($mimeType, 'image/')) {

                $actualite->updateQuietly([
                    'media_type' => 'image',
                    'thumbnail_url' => $media,
                ]);

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | CAS 2 : VIDÉO
            |--------------------------------------------------------------------------
            */

            if (!str_starts_with($mimeType, 'video/')) {

                Log::warning(
                    'Format média non pris en charge',
                    [
                        'actualite_id' => $actualite->id,
                        'mime_type' => $mimeType,
                    ]
                );

                return;
            }

            // Chemin physique de la vidéo sur O2switch.
            $videoPath = $disk->path($media);

            // Initialiser Cloudinary à partir de CLOUDINARY_URL.
            $cloudinary = new Cloudinary();

            // Envoyer une copie de la vidéo vers Cloudinary.
            $result = $cloudinary->uploadApi()->upload(
                $videoPath,
                [
                    'resource_type' => 'video',

                    'folder' => 'fsihub/actualites',

                    'public_id' => 'actualite_'
                        . $actualite->id,

                    'overwrite' => true,

                    'chunk_size' => 6000000,
                ]
            );

            // Vérifier la présence de l'URL vidéo.
            if (empty($result['secure_url'])) {

                throw new \RuntimeException(
                    'Cloudinary n’a pas retourné d’URL vidéo.'
                );
            }

            $videoUrl = $result['secure_url'];

            // Construire l'URL de la miniature.
            $thumbnailUrl = preg_replace(
                '#/video/upload/#',
                '/video/upload/so_30,f_jpg,q_auto,w_800/',
                $videoUrl,
                1
            );

            // Remplacer l'extension vidéo par JPG.
            $thumbnailUrl = preg_replace(
                '/\.[^\.\/?]+$/',
                '.jpg',
                $thumbnailUrl
            );

            // Enregistrer sans relancer l'Observer.
            $actualite->updateQuietly([
                'media_type' => 'video',
                'thumbnail_url' => $thumbnailUrl,
            ]);

            Log::info('Miniature générée avec succès', [
                'actualite_id' => $actualite->id,
                'thumbnail_url' => $thumbnailUrl,
            ]);

        } catch (Throwable $e) {

            Log::error(
                'Erreur génération miniature actualité',
                [
                    'actualite_id' => $actualite->id,
                    'error' => $e->getMessage(),
                ]
            );
        }
    }
}
