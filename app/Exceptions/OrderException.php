<?php

namespace App\Exceptions;

use RuntimeException;

/** A problem with an order that is safe to show to the customer or staff member. */
class OrderException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 422)
    {
        parent::__construct($message);
    }
}
