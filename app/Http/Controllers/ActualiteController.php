<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use App\Services\PublishedNewsCatalog;
use Illuminate\Http\JsonResponse;

class ActualiteController extends Controller
{
    public function index(PublishedNewsCatalog $catalog): JsonResponse
    {
        return response()->json($catalog->latest()->map(
            fn (Actualite $article) => $this->formatPublicText($article) + $this->formatMedia($article)
        ));
    }

    public function show($id): JsonResponse
    {
        $article = Actualite::where('is_published', true)->find($id);

        if (!$article) {
            return response()->json(['message' => 'Actualité introuvable'], 404);
        }

        return response()->json($this->formatPublicText($article) + $this->formatMedia($article));
    }

    private function formatPublicText(Actualite $article): array
    {
        return [
            'id' => $article->id,
            'titre' => $article->titre,
            'location' => $article->location,
            'description' => $article->description,
            'media_type' => $article->media_type,
            'rating' => (float) $article->rating,
            'filter_type' => $article->filter_type,
            'is_published' => (bool) $article->is_published,
            'likes_count' => $article->likes_count ?? 0,
            'created_at' => $article->created_at?->toJSON(),
            'updated_at' => $article->updated_at?->toJSON(),
        ];
    }

    private function formatMedia(Actualite $article): array
    {
        return [
            'image_url' => $this->mediaUrl($article->image_url),
            'thumbnail_url' => $this->mediaUrl($article->thumbnail_url),
        ];
    }

    private function mediaUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return filter_var($path, FILTER_VALIDATE_URL) ? $path : asset('storage/' . ltrim($path, '/'));
    }
}
