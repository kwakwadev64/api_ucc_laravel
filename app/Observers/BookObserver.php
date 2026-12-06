<?php

namespace App\Observers;

use App\Models\Book;
use App\Services\PublicCatalogCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class BookObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function saved(Book $book): void
    {
        $this->cache->forget(PublicCatalogCache::BOOKS);
    }

    public function deleted(Book $book): void
    {
        $this->cache->forget(PublicCatalogCache::BOOKS);
    }
}
