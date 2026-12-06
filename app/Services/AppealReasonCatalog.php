<?php

namespace App\Services;

use App\Models\AppealReason;

class AppealReasonCatalog
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function active(): array
    {
        return $this->cache->remember(
            PublicCatalogCache::APPEAL_REASONS,
            60,
            fn () => AppealReason::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'requires_attachment', 'requires_description'])
                ->toArray()
        );
    }
}
