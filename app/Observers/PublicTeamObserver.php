<?php

namespace App\Observers;

use App\Services\PublicCatalogCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

class PublicTeamObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function saved(Model $record): void
    {
        $this->cache->forget(PublicCatalogCache::TEAM);
    }

    public function deleted(Model $record): void
    {
        $this->cache->forget(PublicCatalogCache::TEAM);
    }
}
