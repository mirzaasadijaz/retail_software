<?php

use App\Enums\MovementType;
use App\Exceptions\StockException;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Services\InventoryService;

beforeEach(function () {
    $this->actingAs($this->user = staff());
    $this->product = Product::factory()->stock(10)->create(['price' => 2.5]);
});

test('staff can add stock', function () {
    $this->post('/inventory', ['product_id' => $this->product->id, 'type' => 'add', 'quantity' => 5, 'notes' => 'Delivery'])
        ->assertSessionHas('success');

    expect($this->product->fresh())->quantity->toBe(15)->net_total->toBe('37.50');
    expect(ProductTransaction::sole())
        ->balance_after->toBe(15)
        ->notes->toBe('Delivery')
        ->user_id->toBe($this->user->id);
});

test('staff can use stock down to exactly zero', function () {
    $this->post('/inventory', ['product_id' => $this->product->id, 'type' => 'use', 'quantity' => 10])->assertSessionHas('success');

    expect($this->product->fresh())->quantity->toBe(0)->net_total->toBe('0.00');
});

test('stock can never go negative', function () {
    $this->post('/inventory', ['product_id' => $this->product->id, 'type' => 'use', 'quantity' => 11])
        ->assertSessionHasErrors(['quantity' => 'Insufficient quantity available. Current stock: 10.']);

    expect($this->product->fresh()->quantity)->toBe(10)->and(ProductTransaction::count())->toBe(0);
});

test('stock cannot exceed the configured limit', function () {
    $this->post('/inventory', ['product_id' => $this->product->id, 'type' => 'add', 'quantity' => 1_000_000])->assertSessionHasErrors('quantity');

    expect($this->product->fresh()->quantity)->toBe(10);
});

test('invalid movements are rejected', function (array $input, string $field) {
    $this->post('/inventory', [...['product_id' => $this->product->id, 'type' => 'add', 'quantity' => 1], ...$input])
        ->assertSessionHasErrors($field);

    expect($this->product->fresh()->quantity)->toBe(10)->and(ProductTransaction::count())->toBe(0);
})->with([
    'zero' => [['quantity' => 0], 'quantity'],
    'negative' => [['quantity' => -5], 'quantity'],
    'fraction' => [['quantity' => '1.5'], 'quantity'],
    'text' => [['quantity' => 'many'], 'quantity'],
    'unknown type' => [['type' => 'steal'], 'type'],
    'unknown product' => [['product_id' => 9999], 'product_id'],
    'long notes' => [['notes' => str_repeat('a', 501)], 'notes'],
]);

test('archived products cannot be moved', function () {
    $this->product->delete();

    $this->post('/inventory', ['product_id' => $this->product->id, 'type' => 'add', 'quantity' => 1])->assertSessionHasErrors('product_id');
});

test('the service guards itself against non-positive quantities', function () {
    app(InventoryService::class)->record($this->product->id, MovementType::Use, -5);
})->throws(StockException::class);

test('a failed ledger write rolls the stock change back', function () {
    ProductTransaction::creating(fn () => throw new RuntimeException('disk full'));

    expect(fn () => app(InventoryService::class)->record($this->product->id, MovementType::Add, 5))->toThrow(RuntimeException::class);
    expect($this->product->fresh()->quantity)->toBe(10);
});

test('the ledger always adds up to the stock level', function () {
    $service = app(InventoryService::class);
    $product = $service->createProduct(['name' => 'Ledger', 'price' => 1], 20);

    foreach ([[MovementType::Use, 7], [MovementType::Add, 12], [MovementType::Use, 25]] as [$type, $quantity]) {
        $service->record($product->id, $type, $quantity);
    }

    $sum = $product->transactions->sum(fn ($m) => $m->type->signed($m->quantity));
    expect($sum)->toBe(0)->and($product->fresh()->quantity)->toBe(0);
});

test('deleting a user keeps the movements they recorded', function () {
    app(InventoryService::class)->record($this->product->id, MovementType::Add, 1, $this->user);
    $this->user->delete();

    expect(ProductTransaction::sole()->user_id)->toBeNull();
    $this->actingAs(admin())->get('/inventory/transactions')->assertOk()->assertSee($this->product->name);
});

test('movements can be filtered by product, type and date', function () {
    $service = app(InventoryService::class);
    $other = Product::factory()->create(['name' => 'Umbrella']);

    $this->travelTo('2026-03-10 23:30:00', fn () => $service->record($this->product->id, MovementType::Add, 1, null, 'march-note'));
    $this->travelTo('2026-04-02 08:00:00', fn () => $service->record($other->id, MovementType::Add, 9, null, 'april-note'));
    $this->travelTo('2026-04-03 08:00:00', fn () => $service->record($other->id, MovementType::Use, 2, null, 'use-note'));

    $this->get('/inventory/transactions')->assertSeeInOrder(['use-note', 'april-note', 'march-note']);
    $this->get('/inventory/transactions?search=umbrella')->assertSee('april-note')->assertDontSee('march-note');
    $this->get('/inventory/transactions?type=use')->assertSee('use-note')->assertDontSee('april-note');
    $this->get('/inventory/transactions?from=2026-03-01&to=2026-03-10')->assertSee('march-note')->assertDontSee('april-note');
    $this->get('/inventory/transactions?from=2026-04-01&to=2026-03-01')->assertSessionHasErrors('to');
});
