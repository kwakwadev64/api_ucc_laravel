<?php

namespace App\Services;

use App\Models\Actualite;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class PublishedNewsCatalog
{
    private const MAX_CACHED_ARTICLES = 200;

    private const MEDIA = ['image_url', 'thumbnail_url'];

    private const PUBLIC_ATTRIBUTES = [
        'id', 'titre', 'location', 'description', 'rating', 'filter_type', 'is_published',
        'media_type', 'likes_count', 'created_at', 'updated_at',
    ];

    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function latest(): Collection
    {
        $query = Actualite::where('is_published', true)->latest()->orderByDesc('id');
        $published = (clone $query)->limit(self::MAX_CACHED_ARTICLES + 1)
            ->get(['id', 'updated_at', ...self::MEDIA]);

        if ($published->count() > self::MAX_CACHED_ARTICLES) {
            return $query->get();
        }

        // La visibilité et les médias sont relus en SQL avant de servir une entrée.
        $version = hash('sha256', serialize($published->map(fn (Actualite $article) => [
            $article->id,
            $article->getRawOriginal('updated_at'),
        ])->all()));

        $payload = $this->cache->remember(
            PublicCatalogCache::NEWS,
            60,
            fn () => [
                'version' => $version,
                'articles' => Actualite::where('is_published', true)
                    ->whereKey($published->modelKeys())
                    ->get()
                    ->mapWithKeys(fn (Actualite $article) => [
                        $article->id => Arr::only($article->getAttributes(), self::PUBLIC_ATTRIBUTES),
                    ])
                    ->all(),
            ],
            fn (array $cached) => ($cached['version'] ?? null) === $version && is_array($cached['articles'] ?? null)
        );

        return $published
            ->filter(fn (Actualite $article) => is_array($payload['articles'][$article->id] ?? null))
            ->map(fn (Actualite $article) => $article->setRawAttributes(
                $article->getAttributes() + Arr::only($payload['articles'][$article->id], self::PUBLIC_ATTRIBUTES),
                true
            ))
            ->values();
    }
}
