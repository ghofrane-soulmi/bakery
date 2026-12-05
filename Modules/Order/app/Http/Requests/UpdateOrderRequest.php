<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

class UpdateOrderRequest extends FormRequest
{
    private ?Order $resolved = null;

    /** The order targeted by the {order} hashid. */
    public function order(): Order
    {
        return $this->resolved ??= Order::findByHashidOrFail((string) $this->route('order'));
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->order()) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(OrderStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
