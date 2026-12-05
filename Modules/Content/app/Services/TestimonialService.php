<?php

namespace Modules\Content\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Content\Models\Testimonial;

class TestimonialService
{
    public const CACHE_KEY = 'content.testimonials.published';

    /** @return Collection<int, Testimonial> */
    public function listPublished(): Collection
    {
        return Testimonial::hydrate(Cache::remember(self::CACHE_KEY, now()->addDay(), fn () => Testimonial::query()
            ->published()
            ->toBase()
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all()));
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
