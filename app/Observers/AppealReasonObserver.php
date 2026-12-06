<?php

namespace App\Observers;

use App\Models\AppealReason;
use App\Services\PublicCatalogCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class AppealReasonObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function saved(AppealReason $reason): void
    {
        $this->cache->forget(PublicCatalogCache::APPEAL_REASONS);
    }

    public function deleted(AppealReason $reason): void
    {
        $this->cache->forget(PublicCatalogCache::APPEAL_REASONS);
    }
}
