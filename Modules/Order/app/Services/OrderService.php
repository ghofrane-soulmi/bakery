<?php

namespace Modules\Order\Services;

use App\Support\LiveBroadcast;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Catalog\Models\Product;
use Modules\Customer\Services\CustomerService;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Exceptions\OrderException;
use Modules\Order\Mail\OrderConfirmationMail;
use Modules\Order\Models\Order;
use Modules\Oven\Services\StockService;

class OrderService
{
    /** Max pieces per product when the pickup is on a later day (no stock baked yet). */
    public const PREORDER_LIMIT = 20;

    public function __construct(
        private readonly CustomerService $customers,
        private readonly PickupSlotService $slots,
        private readonly StockService $stock,
    ) {}

    /**
     * @param  array{status?: string, date?: string, search?: string}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function listOrders(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Order::query()
            ->with(['customer', 'items.product'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->forPickupOn(Carbon::parse($date)))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->orderBy('pickup_slot_start')
            ->paginate($perPage);
    }

    public function getOrder(int $id): Order
    {
        return Order::query()->with(['customer', 'items.product'])->findOrFail($id);
    }

    /**
     * Places an order: checks the slot and the stock under lock, reserves the stock,
     * then (after commit) broadcasts the new quantities and sends the confirmation e-mail.
     *
     * @param  array{name: string, email: string, phone: string, pickup_slot_start: string, items: array<int|string, int>, notes?: string|null}  $data
     *                                                                                                                                         items = [product_id => quantity]
     */
    public function createOrder(array $data): Order
    {
        $items = collect($data['items'])
            ->mapWithKeys(fn ($qty, $id) => [(int) $id => (int) $qty])
            ->filter(fn (int $qty) => $qty > 0);

        if ($items->isEmpty()) {
            throw OrderException::emptyCart();
        }

        $pickup = Carbon::parse($data['pickup_slot_start'])->seconds(0);

        $order = DB::transaction(function () use ($data, $items, $pickup) {
            // Lock the products first: two customers ordering the last croissant are serialized here.
            $products = Product::query()->whereKey($items->keys())->lockForUpdate()->get()->keyBy('id');

            if (! $this->slots->isBookable($pickup)) {
                throw OrderException::slotUnavailable();
            }

            foreach ($items as $productId => $qty) {
                $product = $products->get($productId);

                if (! $product?->is_active) {
                    throw OrderException::productUnavailable($product->name ?? 'Ce produit');
                }

                if ($pickup->isToday()) {
                    $available = $this->stock->computeAvailability($productId);
                    if ($qty > $available) {
                        throw OrderException::insufficientStock($productId, $product->name, $available);
                    }
                } elseif ($qty > self::PREORDER_LIMIT) {
                    throw OrderException::preorderLimit($product->name, self::PREORDER_LIMIT);
                }
            }

            $customer = $this->customers->upsertCustomer($data);

            $order = Order::query()->create([
                'number' => $this->nextNumber(),
                'customer_id' => $customer->id,
                'pickup_slot_start' => $pickup,
                'status' => OrderStatus::New,
                'total' => $items->sum(fn (int $qty, int $id) => $qty * (float) $products[$id]->price),
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            ]);

            foreach ($items as $productId => $qty) {
                $order->items()->create([
                    'product_id' => $productId,
                    'quantity' => $qty,
                    'unit_price' => $products[$productId]->price,
                ]);
            }

            $this->refreshStock($order);

            return $order;
        });

        $order->load(['customer', 'items.product']);

        DB::afterCommit(fn () => Mail::to($order->customer->email)->queue(new OrderConfirmationMail($order)));
        LiveBroadcast::afterCommit(new OrderPlaced($order));

        return $order;
    }

    /** @param array{status?: string|OrderStatus, notes?: string|null} $data */
    public function updateOrder(int $id, array $data): Order
    {
        $order = $this->getOrder($id);

        if (array_key_exists('notes', $data)) {
            $order->update(['notes' => $data['notes']]);
        }

        if (isset($data['status'])) {
            $status = $data['status'] instanceof OrderStatus ? $data['status'] : OrderStatus::from($data['status']);
            if ($status !== $order->status) {
                $order = $this->changeStatus($order, $status);
            }
        }

        return $order->refresh();
    }

    public function changeStatus(Order $order, OrderStatus $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canTransitionTo($status)) {
                throw OrderException::invalidTransition($order->status, $status);
            }

            $from = $order->status;
            $order->update(['status' => $status]);

            // Cancelling gives the reserved pieces back to the showcase.
            if ($status === OrderStatus::Cancelled) {
                $this->refreshStock($order);
            }

            LiveBroadcast::afterCommit(new OrderStatusChanged($order, $from));

            return $order;
        });
    }

    public function advanceOrder(Order $order): Order
    {
        $next = $order->status->next() ?? throw OrderException::invalidTransition($order->status, $order->status);

        return $this->changeStatus($order, $next);
    }

    public function cancelOrder(Order $order): Order
    {
        return $this->changeStatus($order, OrderStatus::Cancelled);
    }

    public function deleteOrder(int $id): void
    {
        $order = $this->getOrder($id);

        if ($order->status !== OrderStatus::Cancelled) {
            throw OrderException::notDeletable();
        }

        $order->delete();
    }

    /** CMD-2026-0042: yearly sequence, generated inside the order transaction. */
    private function nextNumber(): string
    {
        $prefix = 'CMD-'.now()->year.'-';

        $last = Order::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /** Only today's pickups touch today's showcase stock. */
    private function refreshStock(Order $order): void
    {
        if (! $order->pickup_slot_start->isToday()) {
            return;
        }

        $order->items()->pluck('product_id')->unique()->each(fn (int $id) => $this->stock->refreshProduct($id));
    }
}
