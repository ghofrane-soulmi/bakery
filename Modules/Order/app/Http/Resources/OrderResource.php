<?php

namespace Modules\Order\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Order\Models\Order;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->hashid,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'pickup_slot_start' => $this->pickup_slot_start->toIso8601String(),
            'pickup_label' => $this->pickupLabel(),
            'total' => (float) $this->total,
            'notes' => $this->notes,
            'customer' => $this->whenLoaded('customer', fn () => [
                'name' => $this->customer->name,
                'email' => $this->customer->email,
                'phone' => $this->customer->phone,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'product' => $item->product?->name,
                'product_slug' => $item->product?->slug,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => $item->lineTotal(),
            ])),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
