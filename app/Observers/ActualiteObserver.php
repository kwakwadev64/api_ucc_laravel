<?php

namespace App\Observers;

use App\Models\Actualite;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Cloudinary\Cloudinary;
use Throwable;

class ActualiteObserver
{
    /**
     * Traitement après la création d'une actualité.
     */
    public function created(Actualite $actualite): void
    {
        $this->generateThumbnail($actualite);
    }

    /**
     * Traitement après la modification d'une actualité.
     */
    public function updated(Actualite $actualite): void
    {
        // On relance le traitement uniquement si le média a changé.
        if ($actualite->wasChanged('image_url')) {
            $this->generateThumbnail($actualite);
        }
    }

    /**
     * Détecte le média et génère sa miniature.
     */
    private function generateThumbnail(Actualite $actualite): void
    {
        try {
            $disk = Storage::disk('public');
            $media = $actualite->image_url;

            // Vérifier que le fichier existe.
            if (!$media || !$disk->exists($media)) {
                Log::warning('Média introuvable pour une actualité', [
                    'actualite_id' => $actualite->id,
                    'media' => $media,
                ]);

                return;
            }

            // Récupérer le type MIME.
            $mimeType = $disk->mimeType($media);

            // CAS 1 : IMAGE
            if (str_starts_with($mimeType, 'image/')) {

                $actualite->updateQuietly([
                    'media_type' => 'image',
                    'thumbnail_url' => $media,
                ]);

                return;
            }

            // CAS 2 : VIDÉO
            if (!str_starts_with($mimeType, 'video/')) {
                Log::warning('Format média non pris en charge', [
                    'actualite_id' => $actualite->id,
                    'mime_type' => $mimeType,
                ]);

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
                    'public_id' => 'actualite_' . $actualite->id,
                    'overwrite' => true,
                    'chunk_size' => 6000000,
                ]
            );

            // Vérifier que Cloudinary a bien retourné une URL.
            if (empty($result['secure_url'])) {
                throw new \RuntimeException(
                    'Cloudinary n’a pas retourné d’URL vidéo.'
                );
            }

            $videoUrl = $result['secure_url'];

            // Construire l'URL de la miniature.
            // so_0 : première image de la vidéo.
            // f_jpg : format JPEG.
            // q_auto : qualité automatique.
            // w_800 : largeur de 800 pixels.

            $thumbnailUrl = preg_replace(
                '#/video/upload/#',
                '/video/upload/so_0,f_jpg,q_auto,w_800/',
                $videoUrl,
                1
            );

            // Remplacer l'extension vidéo par JPG.
            $thumbnailUrl = preg_replace(
                '/\.[^\.\/?]+$/',
                '.jpg',
                $thumbnailUrl
            );

            // Enregistrer les informations sans relancer l'Observer.
            $actualite->updateQuietly([
                'media_type' => 'video',
                'thumbnail_url' => $thumbnailUrl,
            ]);

            Log::info('Miniature générée avec succès', [
                'actualite_id' => $actualite->id,
                'thumbnail_url' => $thumbnailUrl,
            ]);

        } catch (Throwable $e) {

            Log::error('Erreur génération miniature actualité', [
                'actualite_id' => $actualite->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
