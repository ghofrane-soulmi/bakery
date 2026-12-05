<?php

namespace Modules\Order\Models;

use App\Support\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Customer\Models\Customer;
use Modules\Order\Database\Factories\OrderFactory;
use Modules\Order\Enums\OrderStatus;

/**
 * @property Carbon $pickup_slot_start
 * @property OrderStatus $status
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use HasHashid;

    protected $fillable = ['number', 'customer_id', 'pickup_slot_start', 'status', 'total', 'notes'];

    protected function casts(): array
    {
        return [
            'pickup_slot_start' => 'datetime',
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
        ];
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeForPickupOn(Builder $query, Carbon $day): void
    {
        $query->where('pickup_slot_start', '>=', $day->copy()->startOfDay())
            ->where('pickup_slot_start', '<', $day->copy()->startOfDay()->addDay());
    }

    public function scopeNotCancelled(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Cancelled);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::Ready]);
    }

    public function pickupLabel(): string
    {
        $end = $this->pickup_slot_start->copy()->addMinutes(30);

        return ucfirst($this->pickup_slot_start->translatedFormat('l j F')).' · '.$this->pickup_slot_start->format('H\hi').' – '.$end->format('H\hi');
    }
}
