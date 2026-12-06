<?php

namespace Tests\Feature;

use App\Models\Tutorial;
use App\Services\PublicCatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class PublicCatalogCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutorial_catalog_has_the_same_json_after_a_hit_and_invalidates_on_commit(): void
    {
        $store = Cache::store(config('cache.catalog_store'));
        $store->forget(PublicCatalogCache::TUTORIALS);

        $this->getJson('/api/tutorials')->assertOk()->assertExactJson(['success' => true, 'data' => []]);
        $this->assertSame([], $store->get(PublicCatalogCache::TUTORIALS));

        DB::transaction(function () {
            Tutorial::create([
                'title' => 'Tutoriel de test',
                'youtube_video_id' => 'fixture-video',
                'youtube_url' => 'https://www.youtube.com/watch?v=fixture-video',
            ]);
        });

        $this->assertNull($store->get(PublicCatalogCache::TUTORIALS));
        $miss = $this->getJson('/api/tutorials')->assertOk()->assertJsonPath('data.0.title', 'Tutoriel de test');
        $this->getJson('/api/tutorials')->assertExactJson($miss->json());
        $this->assertIsArray($store->get(PublicCatalogCache::TUTORIALS));

        DB::beginTransaction();
        Tutorial::firstOrFail()->update(['title' => 'Titre annulé']);
        DB::rollBack();

        $this->getJson('/api/tutorials')->assertExactJson($miss->json());
        $store->forget(PublicCatalogCache::TUTORIALS);
    }

    public function test_cache_connection_failure_reads_the_source(): void
    {
        Cache::shouldReceive('store')->once()->andThrow(new RuntimeException('Cache indisponible'));

        $this->assertSame(
            [['id' => 1]],
            app(PublicCatalogCache::class)->remember(PublicCatalogCache::BOOKS, 60, fn () => [['id' => 1]])
        );
    }
}
