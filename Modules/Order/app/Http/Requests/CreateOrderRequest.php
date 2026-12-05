<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Order\Models\Order;

/** Spec 4.6: name ≤ 100, valid e-mail, phone, future open slot (checked in the service), quantity ≤ stock (idem). */
class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::baseRules();
    }

    /** Shared with the Checkout Livewire component. */
    public static function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+().\s-]{8,20}$/'],
            'pickup_slot_start' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['pickup_slot_start' => 'créneau de retrait', 'items' => 'panier'];
    }
}
