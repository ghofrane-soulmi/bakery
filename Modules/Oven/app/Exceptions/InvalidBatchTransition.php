<?php

namespace Modules\Oven\Exceptions;

use DomainException;
use Modules\Oven\Enums\BatchStatus;

class InvalidBatchTransition extends DomainException
{
    public static function make(BatchStatus $from, BatchStatus $to): self
    {
        return new self(sprintf(
            'Impossible de passer une fournée « %s » à « %s ».',
            $from->getLabel(),
            $to->getLabel(),
        ));
    }

    public static function notEditable(): self
    {
        return new self('Seule une fournée programmée peut être modifiée ou supprimée.');
    }
}
