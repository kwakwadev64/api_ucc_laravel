<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Actualite;
use App\Models\AppealReason;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Promotion;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PublicCatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicAcademicCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_news_cache_excludes_media_urls_and_respects_direct_unpublication(): void
    {
        $cache = Cache::store(config('cache.catalog_store'));
        $cache->forget(PublicCatalogCache::NEWS);
        $published = Actualite::withoutEvents(fn () => Actualite::create([
            'titre' => 'Annonce publique',
            'description' => 'Description publique',
            'location' => 'Campus',
            'image_url' => 'https://example.test/a.jpg?token=test-only',
            'thumbnail_url' => 'https://example.test/b.jpg?token=test-only',
            'is_published' => true,
        ]));
        Actualite::withoutEvents(fn () => Actualite::create([
            'titre' => 'Brouillon privé',
            'description' => 'Description non publiée',
            'location' => 'Campus',
            'image_url' => 'draft.jpg',
            'is_published' => false,
        ]));

        $miss = $this->getJson('/api/actualites')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.image_url', 'https://example.test/a.jpg?token=test-only');
        $this->getJson('/api/actualites')->assertExactJson($miss->json());
        $this->getJson('/api/accueil-site')->assertOk()->assertJsonCount(1, 'actualites')
            ->assertJsonPath('actualites.0.titre', 'Annonce publique');
        $payload = $cache->get(PublicCatalogCache::NEWS);

        $this->assertSame([$published->id], array_keys($payload['articles']));
        $this->assertArrayNotHasKey('image_url', $payload['articles'][$published->id]);
        $this->assertArrayNotHasKey('thumbnail_url', $payload['articles'][$published->id]);
        $this->assertStringNotContainsString('test-only', serialize($payload));

        DB::table('actualites')->where('id', $published->id)->update(['is_published' => false]);
        $this->getJson('/api/actualites')->assertExactJson([]);
        $this->getJson('/api/accueil-site')->assertOk()->assertJsonCount(0, 'actualites');
        $this->assertSame([], $cache->get(PublicCatalogCache::NEWS)['articles']);
        $cache->forget(PublicCatalogCache::NEWS);
    }

    public function test_course_and_schedule_use_public_references_without_caching_protected_rows(): void
    {
        $cache = Cache::store(config('cache.catalog_store'));
        $cache->forget(PublicCatalogCache::ACADEMIC_REFERENCES);
        $cache->forget(PublicCatalogCache::ACADEMIC_COUNTS);
        $year = AcademicYear::create(['name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31']);
        $faculty = Faculty::create(['name' => 'Faculté publique de test']);
        $promotion = Promotion::forceCreate([
            'name' => 'L1', 'level' => 'L1', 'faculty_id' => $faculty->id, 'academic_year_id' => $year->id,
        ]);
        $student = User::factory()->create([
            'role' => 'student', 'faculty_id' => $faculty->id, 'promotion_id' => $promotion->id,
            'academic_year_id' => $year->id,
        ]);
        $teacher = User::factory()->create(['role' => 'teacher', 'first_name' => 'Personne-fixture']);
        $course = Course::withoutEvents(fn () => Course::create([
            'title' => 'Cours réservé', 'description' => 'Texte réservé',
            'teacher_id' => $teacher->id, 'promotion_id' => $promotion->id,
            'academic_year_id' => $year->id, 'is_published' => true,
        ]));
        $schedule = Schedule::withoutEvents(fn () => Schedule::create([
            'title' => 'Horaire réservé', 'file_path' => 'schedules/private-fixture.pdf', 'file_type' => 'pdf', 'type' => 'course',
            'faculty_id' => $faculty->id, 'promotion_id' => $promotion->id,
            'academic_year_id' => $year->id, 'is_active' => true, 'uploaded_by' => $teacher->id,
        ]));
        Sanctum::actingAs($student);

        $courses = $this->getJson('/api/courses')->assertOk()->assertJsonPath('data.0.promotion.name', 'L1');
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->getJson('/api/courses')->assertExactJson($courses->json());
            $this->getJson('/api/course-schedules')->assertOk()
                ->assertJsonPath('data.0.faculty.name', 'Faculté publique de test')
                ->assertJsonPath('data.0.promotion.name', 'L1');
            $queries = implode("\n", array_column(DB::getQueryLog(), 'query'));
            $this->assertDoesNotMatchRegularExpression('/\bfrom\s+[`"]?(promotions|faculties)\b/i', $queries);
        } finally {
            DB::disableQueryLog();
        }

        $payload = serialize($cache->get(PublicCatalogCache::ACADEMIC_REFERENCES));
        foreach (['Cours réservé', 'Horaire réservé', 'Personne-fixture', 'private-fixture.pdf', 'recours_is_open'] as $privateValue) {
            $this->assertStringNotContainsString($privateValue, $payload);
        }

        DB::transaction(fn () => $promotion->update(['name' => 'L1 renommée']));
        $this->getJson('/api/courses')->assertOk()->assertJsonPath('data.0.promotion.name', 'L1 renommée');

        $this->getJson('/api/accueil-site')->assertOk()
            ->assertJsonPath('cours_count', 1)
            ->assertJsonPath('bats_count', 1);
        $this->assertSame(['cours_count' => 1, 'bats_count' => 1, 'photos_count' => 0], $cache->get(PublicCatalogCache::ACADEMIC_COUNTS));

        DB::table('courses')->where('id', $course->id)->update(['is_published' => false]);
        DB::table('schedules')->where('id', $schedule->id)->update(['is_active' => false]);
        $this->getJson('/api/courses')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/course-schedules')->assertOk()->assertJsonCount(0, 'data');
        DB::transaction(fn () => $schedule->delete());
        $this->getJson('/api/accueil-site')->assertOk()->assertJsonPath('bats_count', 0);
        $cache->forget(PublicCatalogCache::ACADEMIC_REFERENCES);
        $cache->forget(PublicCatalogCache::ACADEMIC_COUNTS);
    }

    public function test_generic_appeal_reasons_are_invalidated_after_commit(): void
    {
        $cache = Cache::store(config('cache.catalog_store'));
        $cache->forget(PublicCatalogCache::APPEAL_REASONS);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/appeal-reasons')->assertOk()->assertJsonCount(0, 'data');
        $reason = DB::transaction(fn () => AppealReason::create([
            'name' => 'Motif de test', 'code' => 'fixture',
            'requires_attachment' => true, 'requires_description' => false, 'is_active' => true,
        ]));
        $this->assertNull($cache->get(PublicCatalogCache::APPEAL_REASONS));
        $this->getJson('/api/appeal-reasons')->assertOk()->assertJsonPath('data.0.code', 'fixture');
        $this->assertArrayNotHasKey('is_active', $cache->get(PublicCatalogCache::APPEAL_REASONS)[0]);

        DB::transaction(fn () => $reason->update(['is_active' => false]));
        $this->getJson('/api/appeal-reasons')->assertOk()->assertJsonCount(0, 'data');
        $cache->forget(PublicCatalogCache::APPEAL_REASONS);
    }
}
