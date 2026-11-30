<?php

namespace App\Models\Concerns;

use App\Services\LookupService;

/**
 * Flushes the cached lookup lists (dropdowns) whenever the model changes.
 */
trait FlushesLookupCache
{
    public static function bootFlushesLookupCache(): void
    {
        $flush = static fn () => app(LookupService::class)->flush(static::class);

        static::saved($flush);
        static::deleted($flush);
    }
}
