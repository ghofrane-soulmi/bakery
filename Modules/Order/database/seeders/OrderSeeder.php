<?php

namespace Modules\Order\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Product;
use Modules\Customer\Models\Customer;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Oven\Services\StockService;

/** Demo orders around today's slots so the back-office has something to show. */
class OrderSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $products = Product::query()->pluck('id', 'slug');
        $prices = Product::query()->pluck('price', 'id');

        $orders = [
            // customer, email, hours from now (slot), status, [slug => qty], note
            ['Camille Martin', 'camille@example.com', -2, OrderStatus::Collected, ['baguette-tradition' => 2, 'croissant-pur-beurre' => 4], null],
            ['Thomas Roux', 'thomas@example.com', 1, OrderStatus::Ready, ['pain-au-chocolat' => 6], 'Pour un brunch'],
            ['Sophie Laurent', 'sophie@example.com', 1, OrderStatus::Confirmed, ['tarte-aux-fraises' => 1, 'baguette-tradition' => 1], null],
            ['Mehdi Amrani', 'mehdi@example.com', 2, OrderStatus::New, ['eclair-au-chocolat' => 4, 'baguette-tradition' => 2], 'Baguettes bien cuites svp'],
            ['Julie Petit', 'julie@example.com', 3, OrderStatus::New, ['pain-au-chocolat' => 2], null],
            ['Lucas Bernard', 'lucas@example.com', 26, OrderStatus::New, ['fraisier-entier' => 1], 'Bougies « 30 » si possible'],
        ];

        foreach ($orders as $i => [$name, $email, $hours, $status, $items, $note]) {
            $customer = Customer::query()->updateOrCreate(['email' => $email], ['name' => $name, 'phone' => '06 '.rand(10, 99).' '.rand(10, 99).' '.rand(10, 99).' '.rand(10, 99)]);
            $slot = now()->addHours($hours)->minute(now()->minute < 30 ? 0 : 30)->second(0);
            $lines = collect($items)->filter(fn ($q, $slug) => isset($products[$slug]));

            $order = Order::query()->create([
                'number' => 'CMD-'.now()->year.'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'customer_id' => $customer->id,
                'pickup_slot_start' => $slot,
                'status' => $status,
                'total' => $lines->sum(fn ($q, $slug) => $q * (float) $prices[$products[$slug]]),
                'notes' => $note,
            ]);

            $lines->each(fn ($q, $slug) => $order->items()->create([
                'product_id' => $products[$slug],
                'quantity' => $q,
                'unit_price' => $prices[$products[$slug]],
            ]));
        }

        $stock->refreshAll();
    }
}
