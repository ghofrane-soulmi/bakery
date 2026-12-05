<?php

namespace Modules\Catalog\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Category;

class CategoryService
{
    public const CACHE_KEY = 'catalog.categories.active';

    /** @return Collection<int, Category> */
    public function listCategories(): Collection
    {
        // Plain attributes are cached (models can't be unserialized from the cache), then rehydrated.
        return Category::hydrate(Cache::remember(self::CACHE_KEY, now()->addDay(), fn () => Category::query()
            ->active()
            ->ordered()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->toBase()
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all()));
    }

    public function getCategory(int $id): Category
    {
        return Category::query()->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function createCategory(array $data): Category
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: $data['name']);
        $data['position'] ??= (int) Category::query()->max('position') + 1;

        $category = Category::query()->create($data);
        $this->flushCache();

        return $category;
    }

    /** @param array<string, mixed> $data */
    public function updateCategory(int $id, array $data): Category
    {
        $category = Category::query()->findOrFail($id);

        if (array_key_exists('slug', $data)) {
            $data['slug'] = $this->uniqueSlug($data['slug'] ?: ($data['name'] ?? $category->name), $category->id);
        }

        $category->update($data);
        $this->flushCache();

        return $category->refresh();
    }

    public function deleteCategory(int $id): void
    {
        Category::query()->findOrFail($id)->delete();
        $this->flushCache();
    }

    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        $slug = $base;
        $i = 2;

        while (Category::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
