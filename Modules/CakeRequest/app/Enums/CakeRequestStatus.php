<?php

namespace Modules\CakeRequest\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** new → quoted (devis envoyé) → accepted | declined; accepted → done. */
enum CakeRequestStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Done = 'done';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::Quoted => 'Devis envoyé',
            self::Accepted => 'Acceptée',
            self::Declined => 'Refusée',
            self::Done => 'Réalisée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Quoted => 'warning',
            self::Accepted => 'success',
            self::Declined => 'danger',
            self::Done => 'gray',
        };
    }

    /** @return array<int, self> */
    public function nextOptions(): array
    {
        return match ($this) {
            self::New => [self::Quoted, self::Declined],
            self::Quoted => [self::Accepted, self::Declined],
            self::Accepted => [self::Done],
            self::Declined, self::Done => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->nextOptions(), true);
    }
}
