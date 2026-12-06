<?php

namespace Tests\Feature;

use App\Models\Actualite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActualitesEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_news_endpoints_only_return_published_records(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            Actualite::create([
                'titre' => "Actualite $i",
                'location' => 'Campus',
                'description' => 'Description',
                'image_url' => "actualites/$i.jpg",
                'is_published' => $i !== 5,
            ]);
        }

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/actualites')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
            ->assertJsonCount(4)
            ->assertJsonMissing(['titre' => 'Actualite 5']);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/accueil-site')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
            ->assertJsonCount(4, 'actualites')
            ->assertJsonMissing(['titre' => 'Actualite 5']);

        $draft = Actualite::where('titre', 'Actualite 5')->firstOrFail();
        $published = Actualite::where('titre', 'Actualite 1')->firstOrFail();

        $this->getJson("/api/actualites/{$draft->id}")->assertNotFound();
        $this->getJson("/api/actualites/{$published->id}")->assertOk()
            ->assertJsonPath('data.titre', 'Actualite 1');

        $published->update(['is_published' => false]);
        $this->getJson("/api/actualites/{$published->id}")->assertNotFound();
    }
}
