<x-app-layout>
    <x-slot:title>Dashboard</x-slot>
    <x-slot:actions>
        <a href="{{ route('inventory.index') }}" class="btn-primary">Record movement</a>
    </x-slot>

    <dl class="card grid gap-px overflow-hidden bg-slate-200 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Stock value</dt>
            <dd class="mt-1 text-2xl font-semibold tracking-tight"><x-money :amount="$summary['value']" :decimals="0" /></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Units in stock</dt>
            <dd class="mt-1 text-2xl font-semibold tracking-tight">{{ number_format($summary['units']) }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Products</dt>
            <dd class="mt-1 text-2xl font-semibold tracking-tight">{{ number_format($summary['products']) }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Need restocking</dt>
            <dd class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-semibold tracking-tight">{{ $summary['low'] + $summary['out'] }}</span>
                <span class="text-sm text-slate-600">{{ $summary['low'] }} low, {{ $summary['out'] }} out</span>
            </dd>
        </div>
    </dl>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2" aria-labelledby="chart-title">
            <h2 id="chart-title" class="font-semibold">Units moved, last 14 days</h2>
            <div class="mt-3"><x-movement-chart :days="$daily" /></div>
        </section>

        <section class="card overflow-hidden" aria-labelledby="attention-title">
            <div class="flex items-center justify-between px-5 pb-3 pt-5">
                <h2 id="attention-title" class="font-semibold">Running low</h2>
                <a href="{{ route('products.index', ['sort' => 'quantity']) }}" class="link text-sm">View all</a>
            </div>
            @forelse ($attention as $product)
                <a href="{{ route('products.show', $product) }}" class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-sm hover:bg-slate-50">
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{ $product->name }}</span>
                        <span class="text-slate-600">{{ $product->quantity }} left</span>
                    </span>
                    <x-stock-badge :status="$product->stockStatus()" />
                </a>
            @empty
                <x-empty-state title="Stock levels are healthy" class="border-t border-slate-100">Products at or below {{ config('retail.low_stock_threshold') }} units are listed here.</x-empty-state>
            @endforelse
        </section>
    </div>

    <section class="card mt-6 overflow-hidden" aria-labelledby="recent-title">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 id="recent-title" class="font-semibold">Latest movements</h2>
            <a href="{{ route('inventory.transactions') }}" class="link text-sm">View all</a>
        </div>
        @include('inventory._ledger', ['transactions' => new \Illuminate\Pagination\LengthAwarePaginator($recent, $recent->count(), 6), 'showProduct' => true])
    </section>
</x-app-layout>
