<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\ProductTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMetrics
{
    /**
     * @return array{products: int, units: int, value: float, low: int, out: int}
     */
    public function summary(): array
    {
        // One aggregate query instead of five counts.
        $row = Product::query()
            ->toBase()
            ->selectRaw('COUNT(*) as products')
            ->selectRaw('COALESCE(SUM(quantity), 0) as units')
            ->selectRaw('COALESCE(SUM(net_total), 0) as value')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= ? THEN 1 ELSE 0 END), 0) as low', [config('retail.low_stock_threshold')])
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock')
            ->first();

        return [
            'products' => (int) $row->products,
            'units' => (int) $row->units,
            'value' => (float) $row->value,
            'low' => (int) $row->low,
            'out' => (int) $row->out_of_stock,
        ];
    }

    /**
     * Units moved in and out per day, oldest first, including days without movements.
     *
     * @return Collection<int, array{date: Carbon, in: int, out: int}>
     */
    public function dailyMovements(int $days = 14): Collection
    {
        $start = today()->subDays($days - 1);

        $totals = ProductTransaction::query()
            ->toBase()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, type, SUM(quantity) as units')
            ->groupByRaw('DATE(created_at), type')
            ->get()
            ->groupBy(fn ($row) => (string) $row->day);

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $totals) {
            $date = $start->copy()->addDays($offset);
            $rows = $totals->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'in' => (int) $rows->where('type', MovementType::Add->value)->sum('units'),
                'out' => (int) $rows->where('type', MovementType::Use->value)->sum('units'),
            ];
        });
    }

    /**
     * @return Collection<int, Product>
     */
    public function needsAttention(int $limit = 6): Collection
    {
        return Product::query()
            ->where('quantity', '<=', config('retail.low_stock_threshold'))
            ->orderBy('quantity')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, ProductTransaction>
     */
    public function recentMovements(int $limit = 6): Collection
    {
        return ProductTransaction::query()
            ->with(['product', 'user'])
            ->newestFirst()
            ->limit($limit)
            ->get();
    }
}
