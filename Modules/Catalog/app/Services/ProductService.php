<?php

namespace Modules\Catalog\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Product;

class ProductService
{
    public const FEATURED_CACHE_KEY = 'catalog.products.featured';

    /**
     * @param  array{category?: string|null, search?: string|null, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function listProducts(array $filters = []): LengthAwarePaginator
    {
        return Product::query()
            ->active()
            ->with(['category', 'media'])
            ->when($filters['category'] ?? null, fn ($q, string $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['search'] ?? null, fn ($q, string $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 24);
    }

    public function getProduct(int $id): Product
    {
        return Product::query()->with(['category', 'media'])->findOrFail($id);
    }

    /**
     * @return Collection<int, Product>
     */
    public function getFeaturedProducts(int $limit = 8): Collection
    {
        // Only the selection is cached: stock must always be read live.
        $ids = Cache::remember(self::FEATURED_CACHE_KEY, now()->addHour(), fn () => Product::query()
            ->active()
            ->featured()
            ->limit($limit)
            ->pluck('id')
            ->all());

        return Product::query()
            ->active()
            ->whereKey($ids)
            ->with(['category', 'media'])
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data): Product
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: $data['name']);

        $product = DB::transaction(fn () => Product::query()->create($data));

        $this->flushCache();

        return $product;
    }

    /**
     * available_quantity is never written here: it is a cache owned by StockService.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(int $id, array $data): Product
    {
        $product = Product::query()->findOrFail($id);
        unset($data['available_quantity']);

        if (array_key_exists('slug', $data) || array_key_exists('name', $data)) {
            $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: ($data['name'] ?? $product->name), $product->id);
        }

        $product->update($data);
        $this->flushCache();

        return $product->refresh();
    }

    public function deleteProduct(int $id): void
    {
        Product::query()->findOrFail($id)->delete();
        $this->flushCache();
    }

    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        $slug = $base;
        $i = 2;

        while (Product::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function flushCache(): void
    {
        Cache::forget(self::FEATURED_CACHE_KEY);
    }
}
