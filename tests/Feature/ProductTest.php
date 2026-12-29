<?php

use App\Enums\MovementType;
use App\Models\Product;

beforeEach(fn () => $this->actingAs($this->admin = admin()));

test('a product is created with its opening stock in the ledger', function () {
    $this->post('/products', ['name' => 'Tea', 'sku' => 'TEA-1', 'price' => '19.99', 'quantity' => 3])
        ->assertRedirect(route('products.index'));

    $product = Product::sole();
    expect($product)->quantity->toBe(3)->net_total->toBe('59.97');

    $movement = $product->transactions()->sole();
    expect($movement)
        ->type->toBe(MovementType::Add)
        ->quantity->toBe(3)
        ->balance_after->toBe(3)
        ->user_id->toBe($this->admin->id);
});

test('a product without opening stock has an empty ledger', function () {
    $this->post('/products', ['name' => 'Tea', 'price' => 5, 'quantity' => 0])->assertSessionHasNoErrors();

    expect(Product::sole())->quantity->toBe(0)->transactions->toBeEmpty();
});

test('invalid products are rejected', function (array $input, string $field) {
    $this->post('/products', [...['name' => 'Tea', 'price' => 5, 'quantity' => 1], ...$input])
        ->assertSessionHasErrors($field);

    expect(Product::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'negative price' => [['price' => -1], 'price'],
    'three decimals' => [['price' => '1.999'], 'price'],
    'price too large' => [['price' => 10_000_000], 'price'],
    'negative quantity' => [['quantity' => -1], 'quantity'],
    'fractional quantity' => [['quantity' => 1.5], 'quantity'],
    'quantity too large' => [['quantity' => 1_000_001], 'quantity'],
]);

test('the largest allowed product fits the net_total column', function () {
    $this->post('/products', ['name' => 'Max', 'price' => '9999999.99', 'quantity' => 1_000_000])->assertSessionHasNoErrors();

    expect(Product::sole()->net_total)->toBe('9999999990000.00');
});

test('SKUs are unique, also against archived products', function () {
    Product::factory()->create(['sku' => 'A-1'])->delete();

    $this->post('/products', ['name' => 'Tea', 'sku' => 'A-1', 'price' => 5, 'quantity' => 1])->assertSessionHasErrors('sku');
});

test('updating a product recalculates its value and never touches stock', function () {
    $product = Product::factory()->stock(4)->create(['price' => 10, 'sku' => 'A-1']);

    $this->get("/products/{$product->id}/edit")->assertOk()->assertSee('4 units in stock');
    $this->put("/products/{$product->id}", ['name' => 'Renamed', 'sku' => 'A-1', 'price' => '12.50', 'quantity' => 999])
        ->assertSessionHasNoErrors();

    expect($product->fresh())->name->toBe('Renamed')->quantity->toBe(4)->net_total->toBe('50.00');
});

test('archiving keeps the ledger and can be undone', function () {
    $this->post('/products', ['name' => 'Tea', 'price' => 5, 'quantity' => 2]);
    $product = Product::sole();

    $this->delete("/products/{$product->id}")->assertRedirect(route('products.index'));
    expect($product->fresh()->trashed())->toBeTrue()->and($product->transactions()->count())->toBe(1);

    $this->get('/products')->assertDontSee('SKU-')->assertSee('No products yet');
    $this->get('/products?archived=1')->assertSee('Tea');
    $this->get('/inventory/transactions')->assertSee('Tea');
    $this->get("/products/{$product->id}")->assertOk()->assertSee('This product is archived');
    $this->get("/products/{$product->id}/edit")->assertNotFound();

    $this->patch("/products/{$product->id}/restore");
    expect($product->fresh()->trashed())->toBeFalse();
});

test('products can be searched, filtered and sorted', function () {
    Product::factory()->stock(50)->create(['name' => 'Green Tea', 'sku' => 'T-1']);
    Product::factory()->stock(3)->create(['name' => 'Black Tea', 'sku' => 'T-2']);
    Product::factory()->stock(0)->create(['name' => 'Coffee', 'sku' => 'C-1']);

    $this->get('/products?search=tea')->assertSee('Green Tea')->assertSee('Black Tea')->assertDontSee('Coffee');
    $this->get('/products?search=c-1')->assertSee('Coffee')->assertDontSee('Green Tea');
    $this->get('/products?status=low')->assertSee('Black Tea')->assertDontSee('Green Tea')->assertDontSee('Coffee');
    $this->get('/products?status=out')->assertSee('Coffee')->assertDontSee('Black Tea');
    $this->get('/products?sort=name')->assertSeeInOrder(['Black Tea', 'Coffee', 'Green Tea']);
    $this->get('/products?sort=password&status=nonsense')->assertOk()->assertSee('Coffee');
});

test('product text is escaped', function () {
    Product::factory()->create(['name' => '<script>alert(1)</script>']);

    $this->get('/products')->assertDontSee('<script>alert(1)</script>', false)->assertSee('<script>alert(1)</script>');
});
