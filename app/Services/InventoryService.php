<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Exceptions\StockException;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes products.quantity, so the stock level and the
 * movement ledger can never drift apart.
 */
class InventoryService
{
    /**
     * @throws StockException
     */
    public function record(int $productId, MovementType $type, int $quantity, ?User $user = null, ?string $notes = null): ProductTransaction
    {
        if ($quantity < 1) {
            throw StockException::invalidQuantity();
        }

        return DB::transaction(function () use ($productId, $type, $quantity, $user, $notes) {
            // The row lock makes concurrent movements on one product queue up,
            // so each one checks the stock level left by the previous one.
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            $balance = $product->quantity + $type->signed($quantity);
            $limit = config('retail.max_quantity');

            if ($balance < 0) {
                throw StockException::insufficient($product->quantity);
            }

            if ($balance > $limit) {
                throw StockException::limitExceeded($limit);
            }

            $product->quantity = $balance;
            $product->save();

            $movement = new ProductTransaction([
                'type' => $type,
                'quantity' => $quantity,
                'notes' => $notes,
            ]);
            $movement->product_id = $product->id;
            $movement->user_id = $user?->id;
            $movement->balance_after = $balance;
            $movement->save();

            return $movement;
        });
    }

    /**
     * Create a product and book its opening stock as the first movement.
     *
     * @param  array{name: string, price: numeric-string|float|int, sku?: ?string, description?: ?string}  $attributes
     *
     * @throws StockException
     */
    public function createProduct(array $attributes, int $openingQuantity = 0, ?User $user = null): Product
    {
        return DB::transaction(function () use ($attributes, $openingQuantity, $user) {
            $product = Product::create($attributes);

            if ($openingQuantity > 0) {
                $this->record($product->id, MovementType::Add, $openingQuantity, $user, 'Opening stock');
            }

            return $product->refresh();
        });
    }

    /**
     * Update catalogue details. The row is locked and re-read because net_total
     * is derived from quantity: saving a stale model while stock is moving
     * would store the wrong value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateProduct(int $productId, array $attributes): Product
    {
        return DB::transaction(function () use ($productId, $attributes) {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $product->update($attributes);

            return $product;
        });
    }
}
