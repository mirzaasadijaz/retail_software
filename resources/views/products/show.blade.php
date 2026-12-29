<x-app-layout>
    <x-slot:title>{{ $product->name }}</x-slot>
    <x-slot:subtitle>{{ $product->sku ?? 'No SKU' }}</x-slot>
    <x-slot:actions>
        @if ($product->trashed())
            @can('restore', $product)
                <form action="{{ route('products.restore', $product) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <x-primary-button>Restore product</x-primary-button>
                </form>
            @endcan
        @else
            @can('update', $product)
                <a href="{{ route('products.edit', $product) }}" class="btn-secondary">Edit</a>
            @endcan
            <a href="{{ route('inventory.index', ['product' => $product->id]) }}" class="btn-primary">Record movement</a>
        @endif
    </x-slot>

    @if ($product->trashed())
        <p class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">This product is archived. Its history is read-only.</p>
    @endif

    <dl class="card grid grid-cols-2 gap-px overflow-hidden bg-slate-200 lg:grid-cols-4">
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">In stock</dt>
            <dd class="mt-1 text-xl font-semibold">{{ number_format($product->quantity) }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Status</dt>
            <dd class="mt-2"><x-stock-badge :status="$product->stockStatus()" /></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Price</dt>
            <dd class="mt-1 text-xl font-semibold"><x-money :amount="$product->price" /></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-sm text-slate-600">Stock value</dt>
            <dd class="mt-1 text-xl font-semibold"><x-money :amount="$product->net_total" /></dd>
        </div>
    </dl>

    @if ($product->description)
        <p class="mt-6 max-w-prose whitespace-pre-line text-slate-700">{{ $product->description }}</p>
    @endif

    <section class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-200 px-5 py-4 font-semibold">Stock history</h2>
        @include('inventory._ledger', ['showProduct' => false])
    </section>
</x-app-layout>
