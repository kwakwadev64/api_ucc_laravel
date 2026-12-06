<?php

namespace App\Services;

use App\Models\PhotoFamille;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class PublicFamilyPhotoCatalog
{
    private const MAX_CACHED_PHOTOS = 200;

    private const TEXT = ['title', 'description'];

    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function latest(array $filters = []): Collection
    {
        $query = PhotoFamille::where('is_active', true)->latest()->orderByDesc('id');
        $active = (clone $query)->limit(self::MAX_CACHED_PHOTOS + 1)->get([
            'id', 'academic_year_id', 'faculty_id', 'promotion_id', 'image_path',
            'is_active', 'created_at', 'updated_at',
        ]);

        if ($active->count() > self::MAX_CACHED_PHOTOS) {
            return $query->where($filters)->get();
        }

        $version = hash('sha256', serialize($active->map(fn (PhotoFamille $photo) => [
            $photo->id,
            $photo->getRawOriginal('updated_at'),
        ])->all()));

        $payload = $this->cache->remember(
            PublicCatalogCache::FAMILY_PHOTOS,
            60,
            fn () => [
                'version' => $version,
                'photos' => PhotoFamille::where('is_active', true)
                    ->whereKey($active->modelKeys())
                    ->get(['id', ...self::TEXT])
                    ->mapWithKeys(fn (PhotoFamille $photo) => [
                        $photo->id => Arr::only($photo->getAttributes(), self::TEXT),
                    ])->all(),
            ],
            fn (array $cached) => ($cached['version'] ?? null) === $version && is_array($cached['photos'] ?? null)
        );

        // Les filtres et l'état actif proviennent des lignes SQL courantes.
        foreach ($filters as $field => $id) {
            $active = $active->where($field, $id);
        }

        return $active
            ->filter(fn (PhotoFamille $photo) => is_array($payload['photos'][$photo->id] ?? null))
            ->map(fn (PhotoFamille $photo) => $photo->setRawAttributes(
                $photo->getAttributes() + Arr::only($payload['photos'][$photo->id], self::TEXT),
                true
            ))
            ->values();
    }
}
