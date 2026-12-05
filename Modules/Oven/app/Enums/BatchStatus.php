<?php

namespace Modules\Oven\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum BatchStatus: string implements HasColor, HasIcon, HasLabel
{
    case Scheduled = 'scheduled';
    case Baking = 'baking';
    case Ready = 'ready';
    case SoldOut = 'sold_out';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scheduled => 'Programmée',
            self::Baking => 'En cuisson',
            self::Ready => 'Prête',
            self::SoldOut => 'Épuisée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Scheduled => 'gray',
            self::Baking => 'warning',
            self::Ready => 'success',
            self::SoldOut => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Scheduled => Heroicon::OutlinedClock,
            self::Baking => Heroicon::OutlinedFire,
            self::Ready => Heroicon::OutlinedCheckCircle,
            self::SoldOut => Heroicon::OutlinedNoSymbol,
        };
    }

    /** Allowed transitions of the batch lifecycle. */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Scheduled => $next === self::Baking,
            self::Baking => $next === self::Ready,
            self::Ready => $next === self::SoldOut,
            self::SoldOut => $next === self::Ready, // re-stock via +1 after a mistaken "épuisé"
        };
    }
}
