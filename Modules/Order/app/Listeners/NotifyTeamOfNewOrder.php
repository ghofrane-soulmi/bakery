<?php

namespace Modules\Order\Listeners;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Number;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Filament\Resources\Orders\OrderResource;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

/** Back-office bell: sales staff and admins see every new order. */
class NotifyTeamOfNewOrder
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('customer');
        $recipients = User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::make()
            ->title("Nouvelle commande {$order->number}")
            ->body("{$order->customer->name} · {$order->pickupLabel()} · ".Number::currency($order->total, 'EUR', 'fr'))
            ->icon('heroicon-o-shopping-bag')
            ->iconColor('info')
            ->actions([
                Action::make('view')->label('Voir')->url(OrderResource::getUrl('view', ['record' => $order])),
            ])
            ->sendToDatabase($recipients);
    }
}
