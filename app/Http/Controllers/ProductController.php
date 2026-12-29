<?php

namespace App\Http\Controllers;

use App\Enums\StockStatus;
use App\Http\Requests\SaveProductRequest;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Whitelisted sort options: query value => [column, direction].
     */
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'name' => ['name', 'asc'],
        'price' => ['price', 'desc'],
        'quantity' => ['quantity', 'asc'],
        'value' => ['net_total', 'desc'],
    ];

    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');

        if ($archived) {
            Gate::authorize('viewArchived', Product::class);
        }

        [$column, $direction] = self::SORTS[$request->string('sort')->value()] ?? self::SORTS['newest'];

        $products = Product::query()
            ->when($archived, fn ($q) => $q->onlyTrashed())
            ->search($request->string('search')->trim()->value())
            ->withStockStatus($request->enum('status', StockStatus::class))
            ->orderBy($column, $direction)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('products.index', compact('products', 'archived'));
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('products.create');
    }

    public function store(SaveProductRequest $request, InventoryService $inventory): RedirectResponse
    {
        $inventory->createProduct(
            Arr::except($request->validated(), 'quantity'),
            $request->integer('quantity'),
            $request->user(),
        );

        return redirect()->route('products.index')
            ->with('success', 'Product created successfully!');
    }

    public function show(Product $product): View
    {
        return view('products.show', [
            'product' => $product,
            'transactions' => $product->transactions()->with('user')->newestFirst()->paginate(15),
        ]);
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('products.edit', compact('product'));
    }

    public function update(SaveProductRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $inventory->updateProduct($product->id, $request->validated());

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully!');
    }

    /**
     * Archive (soft delete), so the product's stock history survives.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Product archived. Its stock history has been kept.');
    }

    public function restore(Product $product): RedirectResponse
    {
        Gate::authorize('restore', $product);

        $product->restore();

        return redirect()->route('products.show', $product)
            ->with('success', 'Product restored.');
    }
}
