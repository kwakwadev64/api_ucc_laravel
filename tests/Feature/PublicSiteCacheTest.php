<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Membre;
use App\Models\PhotoFamille;
use App\Models\Promotion;
use App\Models\SectionEquipe;
use App\Models\User;
use App\Services\PublicCatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicSiteCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_and_home_share_public_photo_text_and_respect_current_visibility(): void
    {
        $cache = Cache::store(config('cache.catalog_store'));
        $cache->forget(PublicCatalogCache::FAMILY_PHOTOS);
        $cache->forget(PublicCatalogCache::ACADEMIC_COUNTS);

        $year = AcademicYear::create([
            'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'status' => 'active',
        ]);
        $faculty = Faculty::create(['name' => 'Faculté de test']);
        $promotion = Promotion::forceCreate([
            'name' => 'L1', 'level' => 'L1', 'faculty_id' => $faculty->id, 'academic_year_id' => $year->id,
        ]);
        $photo = PhotoFamille::withoutEvents(fn () => PhotoFamille::create([
            'title' => 'Photo publique', 'description' => 'Album de test', 'is_active' => true,
            'image_path' => 'https://example.test/photo.jpg?token=fixture',
            'faculty_id' => $faculty->id, 'promotion_id' => $promotion->id, 'academic_year_id' => $year->id,
        ]));

        $gallery = $this->getJson('/api/galerie-site')->assertOk()->assertJsonPath('data.0.evenement', 'Photo publique');
        $url = '/api/galerie-site?promotion_id='.$promotion->id;
        $this->getJson($url)->assertOk()->assertJsonPath('data', $gallery->json('data'));
        $this->assertSame(
            [$photo->id => ['title' => 'Photo publique', 'description' => 'Album de test']],
            $cache->get(PublicCatalogCache::FAMILY_PHOTOS)['photos']
        );

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/home')->assertOk()->assertJsonPath('photos_famille.0.title', 'Photo publique');
        $this->getJson('/api/accueil-site')->assertOk()->assertJsonPath('photos_count', 1);

        DB::table('photo_familles')->where('id', $photo->id)->update(['is_active' => false]);
        $this->getJson($url)->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/home')->assertOk()->assertJsonPath('photos_famille', []);

        DB::transaction(fn () => $photo->delete());
        $this->assertNull($cache->get(PublicCatalogCache::FAMILY_PHOTOS));
        $this->getJson('/api/accueil-site')->assertOk()->assertJsonPath('photos_count', 0);
        $cache->forget(PublicCatalogCache::FAMILY_PHOTOS);
        $cache->forget(PublicCatalogCache::ACADEMIC_COUNTS);
    }

    public function test_team_cache_excludes_profile_links_and_checks_current_membership(): void
    {
        $cache = Cache::store(config('cache.catalog_store'));
        $cache->forget(PublicCatalogCache::TEAM);
        $section = SectionEquipe::create([
            'annee' => '2026', 'section_id' => 'test', 'titre' => 'Équipe de test', 'description' => 'Section publique',
        ]);
        $member = Membre::create([
            'nom' => 'Nom de test', 'role' => 'Développement', 'description' => 'Présentation publique',
            'photo' => 'https://example.test/membre.jpg?token=fixture',
            'github' => 'https://example.test/github-fixture',
        ]);
        $section->membres()->attach($member);

        $miss = $this->getJson('/api/equipes-site')->assertOk()
            ->assertJsonPath('annees', ['2026'])
            ->assertJsonPath('donnees.2026.0.membres.0.nom', 'Nom de test');
        $this->getJson('/api/equipes-site')->assertExactJson($miss->json());
        $this->assertSame(
            [$member->id => ['role' => 'Développement', 'description' => 'Présentation publique']],
            $cache->get(PublicCatalogCache::TEAM)['members']
        );

        DB::transaction(fn () => $member->update(['role' => 'Coordination']));
        $this->assertNull($cache->get(PublicCatalogCache::TEAM));
        $this->getJson('/api/equipes-site')->assertOk()
            ->assertJsonPath('donnees.2026.0.membres.0.role', 'Coordination');

        $section->membres()->detach($member);
        $this->getJson('/api/equipes-site')->assertOk()
            ->assertJsonPath('donnees.2026.0.membres', []);
        $cache->forget(PublicCatalogCache::TEAM);
    }
}
