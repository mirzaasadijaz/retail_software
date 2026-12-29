<?php

namespace App\Enums;

enum StockStatus: string
{
    case InStock = 'in';
    case Low = 'low';
    case Out = 'out';

    public static function fromQuantity(int $quantity): self
    {
        return match (true) {
            $quantity <= 0 => self::Out,
            $quantity <= config('retail.low_stock_threshold') => self::Low,
            default => self::InStock,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::Low => 'Low stock',
            self::Out => 'Out of stock',
        };
    }
}
