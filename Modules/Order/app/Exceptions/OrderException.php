<?php

namespace Modules\Order\Exceptions;

use DomainException;
use Modules\Order\Enums\OrderStatus;

/** Business rule violations while placing or updating an order. The message is safe to show to customers. */
class OrderException extends DomainException
{
    /** Field the error belongs to (for form display), e.g. "items.3" or "pickup_slot_start". */
    public string $field = 'order';

    public static function insufficientStock(int $productId, string $productName, int $available): self
    {
        $e = new self($available > 0
            ? "Il ne reste que {$available} « {$productName} » aujourd’hui."
            : "« {$productName} » est épuisé pour aujourd’hui.");
        $e->field = "items.{$productId}";

        return $e;
    }

    public static function preorderLimit(string $productName, int $limit): self
    {
        $e = new self("Pour une précommande, « {$productName} » est limité à {$limit} pièces.");
        $e->field = 'items';

        return $e;
    }

    public static function productUnavailable(string $productName): self
    {
        $e = new self("« {$productName} » n’est plus proposé à la vente.");
        $e->field = 'items';

        return $e;
    }

    public static function emptyCart(): self
    {
        $e = new self('Votre panier est vide.');
        $e->field = 'items';

        return $e;
    }

    public static function slotUnavailable(): self
    {
        $e = new self('Ce créneau n’est plus disponible. Merci d’en choisir un autre.');
        $e->field = 'pickup_slot_start';

        return $e;
    }

    public static function invalidTransition(OrderStatus $from, OrderStatus $to): self
    {
        $e = new self(sprintf('Impossible de passer une commande « %s » à « %s ».', $from->getLabel(), $to->getLabel()));
        $e->field = 'status';

        return $e;
    }

    public static function notDeletable(): self
    {
        $e = new self('Seule une commande annulée peut être supprimée.');
        $e->field = 'status';

        return $e;
    }
}
