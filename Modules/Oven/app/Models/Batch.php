<?php

namespace Modules\Oven\Models;

use App\Support\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\Product;
use Modules\Oven\Database\Factories\BatchFactory;
use Modules\Oven\Enums\BatchStatus;
use Modules\User\Models\User;

class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory, HasHashid;

    protected $fillable = [
        'product_id', 'quantity', 'remaining_quantity', 'status', 'baking_minutes',
        'started_at', 'ready_at', 'sold_out_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => BatchStatus::class,
            'quantity' => 'integer',
            'remaining_quantity' => 'integer',
            'baking_minutes' => 'integer',
            'started_at' => 'datetime',
            'ready_at' => 'datetime',
            'sold_out_at' => 'datetime',
        ];
    }

    protected static function newFactory(): BatchFactory
    {
        return BatchFactory::new();
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeToday(Builder $query): void
    {
        $query->where('created_at', '>=', today());
    }

    public function scopeStatus(Builder $query, BatchStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /** 0 → 1 progress of the baking, based on started_at / ready_at. */
    public function progress(): float
    {
        if ($this->status !== BatchStatus::Baking || ! $this->started_at || ! $this->ready_at) {
            return $this->status === BatchStatus::Scheduled ? 0.0 : 1.0;
        }

        $total = max(1, $this->started_at->diffInSeconds($this->ready_at));

        return min(1.0, max(0.0, $this->started_at->diffInSeconds(now()) / $total));
    }

    /** Minimal public payload — no personal data ever goes on the public channel. */
    public function toBroadcast(): array
    {
        return [
            'id' => $this->hashid,
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'quantity' => $this->quantity,
            'remaining_quantity' => $this->remaining_quantity,
            'started_at' => $this->started_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'product' => [
                'id' => $this->product->hashid,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
                'available_quantity' => $this->product->available_quantity,
            ],
        ];
    }
}
