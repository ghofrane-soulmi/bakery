<?php

namespace Modules\Catalog\Models;

use App\Support\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Database\Factories\ProductFactory;
use Modules\Oven\Models\Batch;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasHashid, InteractsWithMedia;

    /** Under this quantity the public site shows "Plus que X". */
    public const LOW_STOCK_THRESHOLD = 5;

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'ingredients',
        'allergens', 'price', 'baking_minutes', 'available_quantity', 'is_featured', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allergens' => 'array',
            'price' => 'decimal:2',
            'baking_minutes' => 'integer',
            'available_quantity' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    public function isLowStock(): bool
    {
        return $this->available_quantity > 0 && $this->available_quantity < self::LOW_STOCK_THRESHOLD;
    }

    public function isSoldOut(): bool
    {
        return $this->available_quantity <= 0;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->fit(Fit::Crop, 640, 800)->format('webp')->nonQueued();
        $this->addMediaConversion('large')->fit(Fit::Max, 1400, 1750)->format('webp');
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 160, 200)->format('webp')->nonQueued();
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('photos');

        return $media?->getUrl($media->hasGeneratedConversion($conversion) ? $conversion : '')
            ?? $this->defaultPhotoUrl();
    }

    /**
     * Stock photo shipped with the code (public/images/products/<slug>.webp), used when no photo was uploaded.
     * Survives redeploys on hosts without a persistent disk, unlike back-office uploads.
     */
    public function defaultPhotoUrl(): ?string
    {
        $path = "images/products/{$this->slug}.webp";

        return is_file(public_path($path)) ? asset($path) : null;
    }
}
