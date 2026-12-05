<?php

namespace Modules\Catalog\Enums;

use Filament\Support\Contracts\HasLabel;

/** The 14 allergens that must be declared under EU regulation (INCO 1169/2011). */
enum Allergen: string implements HasLabel
{
    case Gluten = 'gluten';
    case Crustaceans = 'crustaceans';
    case Eggs = 'eggs';
    case Fish = 'fish';
    case Peanuts = 'peanuts';
    case Soy = 'soy';
    case Milk = 'milk';
    case Nuts = 'nuts';
    case Celery = 'celery';
    case Mustard = 'mustard';
    case Sesame = 'sesame';
    case Sulphites = 'sulphites';
    case Lupin = 'lupin';
    case Molluscs = 'molluscs';

    public function getLabel(): string
    {
        return match ($this) {
            self::Gluten => 'Gluten',
            self::Crustaceans => 'Crustacés',
            self::Eggs => 'Œufs',
            self::Fish => 'Poissons',
            self::Peanuts => 'Arachides',
            self::Soy => 'Soja',
            self::Milk => 'Lait',
            self::Nuts => 'Fruits à coque',
            self::Celery => 'Céleri',
            self::Mustard => 'Moutarde',
            self::Sesame => 'Sésame',
            self::Sulphites => 'Sulfites',
            self::Lupin => 'Lupin',
            self::Molluscs => 'Mollusques',
        };
    }
}
