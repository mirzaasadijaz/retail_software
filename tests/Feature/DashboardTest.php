<?php

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\InventoryService;
use App\View\Components\MovementChart;
use Database\Seeders\DemoSeeder;

test('the dashboard renders without any data', function () {
    $this->actingAs(staff())->get('/dashboard')->assertOk()->assertSee('Stock levels are healthy');
});

test('the summary counts value, units and stock levels', function () {
    Product::factory()->stock(11)->create(['price' => 10]);
    Product::factory()->stock(10)->create(['price' => 1.5]);
    Product::factory()->stock(0)->create(['price' => 99]);
    Product::factory()->stock(500)->create()->delete();

    expect(app(DashboardMetrics::class)->summary())
        ->toBe(['products' => 3, 'units' => 21, 'value' => 125.0, 'low' => 1, 'out' => 1]);
});

test('daily movements are summed per day, with gaps filled', function () {
    $this->travelTo('2026-05-20 12:00:00');
    $product = Product::factory()->stock(100)->create();
    $service = app(InventoryService::class);

    $this->travelTo('2026-05-18 09:00:00');
    $service->record($product->id, MovementType::Add, 5);
    $service->record($product->id, MovementType::Add, 6);
    $service->record($product->id, MovementType::Use, 4);
    $this->travelTo('2026-05-20 12:00:00');

    $days = app(DashboardMetrics::class)->dailyMovements(3)
        ->map(fn ($d) => [$d['date']->toDateString(), $d['in'], $d['out']])->all();

    expect($days)->toBe([['2026-05-18', 11, 4], ['2026-05-19', 0, 0], ['2026-05-20', 0, 0]]);
});

test('chart gridlines are round and cover the maximum', function (int $max, int $step, int $ceiling) {
    $chart = new MovementChart(collect([['date' => today(), 'in' => $max, 'out' => 0]]));

    expect([$chart->step, $chart->ceiling])->toBe([$step, $ceiling]);
})->with([[0, 1, 1], [7, 2, 8], [83, 20, 100], [100, 20, 100], [240, 50, 250], [12345, 5000, 15000]]);

test('demo data is consistent and seeded only once', function () {
    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe(2)->and(Product::count())->toBe(18);
    expect(ProductTransaction::max('created_at'))->toBeLessThan(now()->toDateTimeString());

    Product::with('transactions')->get()->each(function (Product $product) {
        expect($product->transactions->sum(fn ($m) => $m->type->signed($m->quantity)))->toBe($product->quantity);
        expect($product->transactions->min('balance_after'))->toBeGreaterThanOrEqual(0);
    });

    $movements = ProductTransaction::count();
    $this->seed(DemoSeeder::class);
    expect(ProductTransaction::count())->toBe($movements);

    $this->actingAs(User::first());
    foreach (['/dashboard', '/products', '/products/'.Product::first()->id, '/inventory', '/inventory/transactions'] as $page) {
        $this->get($page)->assertOk();
    }
});

test('demo data never lands in an existing or production database', function () {
    $user = staff();
    $this->seed(DemoSeeder::class);
    expect(Product::count())->toBe(0);

    $user->delete();
    app()->detectEnvironment(fn () => 'production');
    app(DemoSeeder::class)->setContainer(app())->__invoke();
    expect(User::count())->toBe(0);
});
