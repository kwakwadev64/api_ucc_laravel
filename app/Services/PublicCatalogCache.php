<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublicCatalogCache
{
    public const BOOKS = 'books:latest:10:v2';

    public const TUTORIALS = 'tutorials:list:v2';

    public const NEWS = 'public-catalog:news-content:v1';

    public const ACADEMIC_REFERENCES = 'public-catalog:academic-references:v1';

    public const ACADEMIC_COUNTS = 'public-catalog:academic-counts:v2';

    public const FAMILY_PHOTOS = 'public-catalog:family-photos:v1';

    public const TEAM = 'public-catalog:team:v1';

    public const APPEAL_REASONS = 'public-catalog:appeal-reasons:v1';

    private const MAX_VALUE_BYTES = 256 * 1024;

    public function remember(string $key, int $seconds, Closure $load, ?Closure $isCurrent = null): array
    {
        try {
            $value = Cache::store(config('cache.catalog_store'))->get($key);

            if (is_array($value) && ($isCurrent === null || $isCurrent($value))) {
                return $value;
            }
        } catch (Throwable $exception) {
            Log::warning('Lecture du catalogue en cache indisponible', ['key' => $key]);
            return $load();
        }

        $value = $load();

        if (strlen(serialize($value)) > self::MAX_VALUE_BYTES) {
            return $value;
        }

        try {
            Cache::store(config('cache.catalog_store'))->put($key, $value, $seconds);
        } catch (Throwable $exception) {
            Log::warning('Écriture du catalogue en cache indisponible', ['key' => $key]);
        }

        return $value;
    }

    public function forget(string $key): void
    {
        try {
            Cache::store(config('cache.catalog_store'))->forget($key);
        } catch (Throwable $exception) {
            Log::warning('Invalidation du catalogue en cache indisponible', ['key' => $key]);
        }
    }
}
