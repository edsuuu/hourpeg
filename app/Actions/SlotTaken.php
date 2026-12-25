<?php

declare(strict_types=1);

namespace App\Actions;

use DomainException;
use Throwable;

final class SlotTaken extends DomainException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Esse horário acabou de ser reservado. Escolha outro.', previous: $previous);
    }
}
