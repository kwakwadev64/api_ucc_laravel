<?php

namespace App\Http\Controllers\site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\PhotoFamille;
use App\Models\Schedule;
use App\Services\PublicCatalogCache;
use App\Services\PublishedNewsCatalog;

class HomeController extends Controller
{
    // Renvoyer toutes les actualités et les compteurs de la page d'accueil.
    public function getHomeData(PublicCatalogCache $cache, PublishedNewsCatalog $news)
    {
        $actualites = $news->latest();
        $counts = $cache->remember(
            PublicCatalogCache::ACADEMIC_COUNTS,
            60,
            fn () => [
                'cours_count' => Course::count(),
                'bats_count' => Schedule::count(),
                'photos_count' => PhotoFamille::count(),
            ]
        );

        return response()->json([
            'actualites' => $actualites,
            'cours_count' => $counts['cours_count'],
            'photos_count' => $counts['photos_count'],
            'bats_count' => $counts['bats_count'],
        ]);
    }
}
