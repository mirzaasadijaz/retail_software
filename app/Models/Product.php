<?php

namespace App\Models;

use App\Enums\StockStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * "quantity" and "net_total" are deliberately missing: stock only changes
     * through InventoryService, and net_total is derived on save.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'price',
        'sku',
        'description',
    ];

    protected $attributes = [
        'quantity' => 0,
        'net_total' => 0,
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'decimal:2',
            'net_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->net_total = round($product->quantity * (float) $product->price, 2);
        });
    }

    /**
     * @return HasMany<ProductTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(ProductTransaction::class);
    }

    public function stockStatus(): StockStatus
    {
        return StockStatus::fromQuantity($this->quantity);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when(filled($term), fn (Builder $q) => $q->where(
            fn (Builder $q) => $q->whereLike('name', "%{$term}%")->orWhereLike('sku', "%{$term}%")
        ));
    }

    public function scopeWithStockStatus(Builder $query, ?StockStatus $status): void
    {
        $threshold = config('retail.low_stock_threshold');

        match ($status) {
            StockStatus::InStock => $query->where('quantity', '>', $threshold),
            StockStatus::Low => $query->whereBetween('quantity', [1, $threshold]),
            StockStatus::Out => $query->where('quantity', '<=', 0),
            null => null,
        };
    }
}
