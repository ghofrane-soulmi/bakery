<?php

namespace Modules\Order\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** new → confirmed → ready → collected; any open order can be cancelled (stock is given back). */
enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Ready = 'ready';
    case Collected = 'collected';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::Confirmed => 'Confirmée',
            self::Ready => 'Prête au retrait',
            self::Collected => 'Retirée',
            self::Cancelled => 'Annulée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Confirmed => 'warning',
            self::Ready => 'success',
            self::Collected => 'gray',
            self::Cancelled => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::New => Heroicon::OutlinedSparkles,
            self::Confirmed => Heroicon::OutlinedCheck,
            self::Ready => Heroicon::OutlinedShoppingBag,
            self::Collected => Heroicon::OutlinedCheckBadge,
            self::Cancelled => Heroicon::OutlinedXCircle,
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::New => in_array($next, [self::Confirmed, self::Cancelled], true),
            self::Confirmed => in_array($next, [self::Ready, self::Cancelled], true),
            self::Ready => in_array($next, [self::Collected, self::Cancelled], true),
            self::Collected, self::Cancelled => false,
        };
    }

    /** The next step in the normal flow (used for the one-click action in the back-office). */
    public function next(): ?self
    {
        return match ($this) {
            self::New => self::Confirmed,
            self::Confirmed => self::Ready,
            self::Ready => self::Collected,
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Confirmed, self::Ready], true);
    }
}
