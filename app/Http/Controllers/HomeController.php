<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\PublicCatalogCache;
use App\Services\PublicFamilyPhotoCatalog;
use App\Services\PublishedNewsCatalog;
use Illuminate\Http\JsonResponse;
use Throwable;

class HomeController extends Controller
{
    public function getHomeData(
        PublicCatalogCache $cache,
        PublishedNewsCatalog $news,
        PublicFamilyPhotoCatalog $photos
    ): JsonResponse
    {
        try {
            return response()->json([
                'actualites' => $news->latest(),
                'photos_famille' => $photos->latest(),
                'books' => $cache->remember(
                    PublicCatalogCache::BOOKS,
                    300,
                    fn () => Book::latest()->take(10)->get()->toArray()
                ),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => 'Impossible de récupérer les données de l’accueil.',
            ], 500);
        }
    }
}
