<?php

namespace App\Enums;

/**
 * Backing values match what the product_transactions.type column has always stored.
 */
enum MovementType: string
{
    case Add = 'add';
    case Use = 'use';

    public function label(): string
    {
        return match ($this) {
            self::Add => 'Stock in',
            self::Use => 'Stock out',
        };
    }

    public function signed(int $quantity): int
    {
        return $this === self::Add ? $quantity : -$quantity;
    }
}
