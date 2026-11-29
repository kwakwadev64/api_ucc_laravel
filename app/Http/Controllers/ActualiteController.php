<?php

namespace App\Http\Controllers;

use App\Models\Actualite;

class ActualiteController extends Controller
{
    /**
     * Construire l'URL d'un média.
     * Prend en charge Cloudinary et le stockage local Laravel.
     */
    private function getMediaUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        // Si c'est déjà une URL complète (Cloudinary, etc.)
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        // Sinon, utiliser le stockage public Laravel.
        return asset('storage/' . ltrim($path, '/'));
    }

    /**
     * Récupérer toutes les actualités publiées.
     */
    public function index()
    {
        $actualites = Actualite::where('is_published', true)
            ->latest()
            ->get()
            ->map(function ($actualite) {
                return [
                    'id'             => $actualite->id,
                    'titre'          => $actualite->titre,
                    'location'       => $actualite->location,
                    'description'    => $actualite->description,

                    // Média original (image ou vidéo)
                    'image_url'      => $this->getMediaUrl(
                        $actualite->image_url
                    ),

                    // Type du média : image ou video
                    'media_type'     => $actualite->media_type,

                    // Miniature automatique (Cloudinary ou stockage local)
                    'thumbnail_url'  => $this->getMediaUrl(
                        $actualite->thumbnail_url
                    ),

                    'rating'         => (float) $actualite->rating,
                    'filter_type'    => $actualite->filter_type,
                    'is_published'   => (bool) $actualite->is_published,
                    'likes_count'    => $actualite->likes_count ?? 0,

                    'created_at'     => $actualite->created_at,
                    'updated_at'     => $actualite->updated_at,
                ];
            });

        return response()->json($actualites, 200);
    }

    /**
     * Récupérer une actualité par son ID.
     */
    public function show($id)
    {
        $actualite = Actualite::find($id);

        if (!$actualite || !$actualite->is_published) {
            return response()->json([
                'message' => 'Actualité introuvable',
            ], 404);
        }

        return response()->json([
            'id'             => $actualite->id,
            'titre'          => $actualite->titre,
            'location'       => $actualite->location,
            'description'    => $actualite->description,

            // Média original (image ou vidéo)
            'image_url'      => $this->getMediaUrl(
                $actualite->image_url
            ),

            // Type du média : image ou video
            'media_type'     => $actualite->media_type,

            // Miniature automatique
            'thumbnail_url'  => $this->getMediaUrl(
                $actualite->thumbnail_url
            ),

            'rating'         => (float) $actualite->rating,
            'filter_type'    => $actualite->filter_type,
            'is_published'   => (bool) $actualite->is_published,
            'likes_count'    => $actualite->likes_count ?? 0,

            'created_at'     => $actualite->created_at,
            'updated_at'     => $actualite->updated_at,
        ], 200);
    }
}
