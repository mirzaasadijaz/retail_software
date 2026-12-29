<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'sku' => fake()->unique()->bothify('SKU-####-??'),
            'price' => fake()->randomFloat(2, 10, 5000),
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Sets the stock level directly, without a ledger entry. Test set-up only.
     */
    public function stock(int $quantity): static
    {
        return $this->state(['quantity' => $quantity]);
    }
}
