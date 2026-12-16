<?php

namespace App\Exceptions;

use DomainException;

class InvalidRaffleDraw extends DomainException
{
    public static function notClosed(): self
    {
        return new self('The raffle must be closed before drawing a winner.');
    }

    public static function noEligibleRegistrations(): self
    {
        return new self('There are no eligible registrations.');
    }
}
