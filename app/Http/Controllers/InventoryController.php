<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Enums\StockStatus;
use App\Exceptions\StockException;
use App\Http\Requests\StoreMovementRequest;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * Current stock levels and the form that records a movement.
     */
    public function index(Request $request): View
    {
        return view('inventory.index', [
            'products' => Product::query()
                ->search($request->string('search')->trim()->value())
                ->withStockStatus($request->enum('status', StockStatus::class))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'options' => Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'quantity']),
        ]);
    }

    /**
     * Record a stock movement (add or use stock).
     */
    public function store(StoreMovementRequest $request, InventoryService $inventory): RedirectResponse
    {
        $type = $request->enum('type', MovementType::class);

        try {
            $movement = $inventory->record(
                $request->integer('product_id'),
                $type,
                $request->integer('quantity'),
                $request->user(),
                $request->validated('notes'),
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        $verb = $type === MovementType::Add ? 'added' : 'removed';

        return back()->with('success', "Stock {$verb} successfully. New balance: {$movement->balance_after}.");
    }

    /**
     * The movement ledger across all products.
     */
    public function transactions(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $transactions = ProductTransaction::query()
            ->with(['product', 'user'])
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->whereHas('product', fn ($q) => $q->search($term)))
            ->when($request->enum('type', MovementType::class), fn ($q, $type) => $q->where('type', $type))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('created_at', '<=', $date.' 23:59:59'))
            ->newestFirst()
            ->paginate(20)
            ->withQueryString();

        return view('inventory.transactions', compact('transactions'));
    }
}
