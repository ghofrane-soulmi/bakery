<?php

namespace Modules\Order\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Order\Exceptions\OrderException;
use Modules\Order\Http\Requests\CreateOrderRequest;
use Modules\Order\Services\CartService;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\PickupSlotService;

/** Checkout: pickup day + 30-minute slot, contact details, validation. No account needed. */
class Checkout extends Component
{
    public const MAX_ATTEMPTS = 5;

    public string $date = '';

    public string $slot = '';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->date = $this->days[0]['date'] ?? '';
    }

    /** @return array<int, array{date: string, label: string, is_today: bool, slots: array<int, array{start: string, label: string, remaining: int}>}> */
    #[Computed]
    public function days(): array
    {
        return app(PickupSlotService::class)->listAvailableDays();
    }

    /** @return array<int, array{start: string, label: string, remaining: int}> */
    #[Computed]
    public function timeSlots(): array
    {
        return collect($this->days)->firstWhere('date', $this->date)['slots'] ?? [];
    }

    public function updatedDate(): void
    {
        $this->slot = '';
        unset($this->timeSlots);
    }

    public function placeOrder(): void
    {
        foreach (['name', 'email', 'phone', 'notes'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $this->validate(
            ['slot' => ['required', 'date_format:Y-m-d H:i']] + Arr::except(CreateOrderRequest::baseRules(), ['pickup_slot_start', 'items', 'items.*']),
            ['slot.required' => 'Choisissez un créneau de retrait.', 'phone.regex' => 'Le numéro de téléphone n’est pas valide.'],
            ['slot' => 'créneau', 'name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone', 'notes' => 'remarque'],
        );

        $key = 'checkout:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->addError('order', 'Trop de tentatives. Merci de réessayer dans une minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $cart = app(CartService::class);

        try {
            $order = app(OrderService::class)->createOrder([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'notes' => $this->notes,
                'pickup_slot_start' => $this->slot,
                'items' => $cart->items(),
            ]);
        } catch (OrderException $e) {
            // Slot taken meanwhile → refresh the grid; stock issue → shown above the summary.
            if ($e->field === 'pickup_slot_start') {
                $this->slot = '';
                unset($this->days, $this->timeSlots);
                $this->addError('slot', $e->getMessage());
            } else {
                $this->addError('order', $e->getMessage());
            }

            return;
        }

        $cart->clear();
        $this->dispatch('cart-updated');

        $this->redirect(URL::signedRoute('order.orders.confirmation', $order));
    }

    public function render(): View
    {
        $lines = app(CartService::class)->lines();

        return view('order::livewire.checkout', [
            'lines' => $lines,
            'total' => round($lines->sum('subtotal'), 2),
        ]);
    }
}
