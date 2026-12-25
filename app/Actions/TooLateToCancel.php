<?php

declare(strict_types=1);

namespace App\Actions;

use DomainException;

/**
 * Vale para cancelar e para remarcar: o prazo do link é um só.
 */
final class TooLateToCancel extends DomainException
{
    public function __construct()
    {
        parent::__construct('O prazo para remarcar ou cancelar pelo link terminou. Fale com o negócio.');
    }
}
