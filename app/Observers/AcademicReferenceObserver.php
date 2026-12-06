<?php

namespace App\Observers;

use App\Services\PublicCatalogCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

class AcademicReferenceObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function saved(Model $reference): void
    {
        $this->cache->forget(PublicCatalogCache::ACADEMIC_REFERENCES);
    }

    public function deleted(Model $reference): void
    {
        $this->cache->forget(PublicCatalogCache::ACADEMIC_REFERENCES);
    }
}
