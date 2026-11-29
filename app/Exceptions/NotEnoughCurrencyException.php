<?php

namespace App\Exceptions;

use App\Enums\CurrencyTypes;
use RuntimeException;

class NotEnoughCurrencyException extends RuntimeException
{
    public function __construct(public readonly CurrencyTypes $currency, public readonly int $amount)
    {
        parent::__construct("Not enough {$currency->value} for a charge of {$amount}.");
    }
}
