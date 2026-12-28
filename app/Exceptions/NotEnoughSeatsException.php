<?php

namespace App\Exceptions;

use RuntimeException;

class NotEnoughSeatsException extends RuntimeException
{
    public function __construct(public readonly int $remaining)
    {
        parent::__construct('There are not enough seats remaining.');
    }
}
