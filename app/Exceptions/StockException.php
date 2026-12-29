<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A stock movement broke a business rule. Messages are safe to show to users.
 */
class StockException extends RuntimeException
{
    public static function insufficient(int $available): self
    {
        return new self("Insufficient quantity available. Current stock: {$available}.");
    }

    public static function invalidQuantity(): self
    {
        return new self('Quantity must be at least 1.');
    }

    public static function limitExceeded(int $limit): self
    {
        return new self('This would push stock above the limit of '.number_format($limit).' units.');
    }
}
