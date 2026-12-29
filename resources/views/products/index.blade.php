@php($filtered = request()->anyFilled(['search', 'status']))

<x-app-layout>
    <x-slot:title>{{ $archived ? 'Archived products' : 'Products' }}</x-slot>
    <x-slot:actions>
        @if ($archived)
            <a href="{{ route('products.index') }}" class="btn-secondary">Back to active products</a>
        @else
            @can('viewArchived', App\Models\Product::class)
                <a href="{{ route('products.index', ['archived' => 1]) }}" class="btn-secondary">View archived</a>
            @endcan
            @can('create', App\Models\Product::class)
                <a href="{{ route('products.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add product</a>
            @endcan
        @endif
    </x-slot>

    <div class="card overflow-hidden" x-data="{ action: '', name: '' }">
        <form method="GET" role="search" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <div class="min-w-48 grow">
                <label for="search" class="label">Search</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Name or SKU" class="field">
            </div>
            <div class="w-40">
                <label for="status" class="label">Stock</label>
                <select id="status" name="status" class="field">
                    <option value="">All levels</option>
                    @foreach (App\Enums\StockStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-44">
                <label for="sort" class="label">Sort by</label>
                <select id="sort" name="sort" class="field">
                    @foreach (['newest' => 'Newest first', 'name' => 'Name', 'price' => 'Highest price', 'quantity' => 'Lowest stock', 'value' => 'Highest value'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-secondary">Apply</button>
            @if ($filtered)
                <a href="{{ route('products.index', $archived ? ['archived' => 1] : []) }}" class="link py-2 text-sm">Clear</a>
            @endif
        </form>

        @if ($products->isEmpty())
            @if ($filtered)
                <x-empty-state title="No products match these filters">Try a different name or SKU, or clear the filters.</x-empty-state>
            @elseif ($archived)
                <x-empty-state title="Nothing is archived">Products you archive are listed here and can be restored.</x-empty-state>
            @else
                <x-empty-state title="No products yet">
                    Products hold the price and stock level of everything you sell.
                    @can('create', App\Models\Product::class)
                        <x-slot:action><a href="{{ route('products.create') }}" class="btn-primary">Add your first product</a></x-slot>
                    @endcan
                </x-empty-state>
            @endif
        @else
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Stock</th>
                            <th scope="col" class="num">Quantity</th>
                            <th scope="col" class="num">Price</th>
                            <th scope="col" class="num">Stock value</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="min-w-52">
                                    <a href="{{ route('products.show', $product) }}" class="font-medium text-slate-900 hover:text-brand-700 hover:underline">{{ $product->name }}</a>
                                    <span class="block text-xs text-slate-500">{{ $product->sku ?? 'No SKU' }}</span>
                                </td>
                                <td><x-stock-badge :status="$product->stockStatus()" /></td>
                                <td class="num">{{ number_format($product->quantity) }}</td>
                                <td class="num"><x-money :amount="$product->price" /></td>
                                <td class="num font-medium text-slate-900"><x-money :amount="$product->net_total" /></td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($archived)
                                        <form action="{{ route('products.restore', $product) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="link" aria-label="Restore {{ $product->name }}">Restore</button>
                                        </form>
                                    @else
                                        @can('update', $product)
                                            <a href="{{ route('products.edit', $product) }}" class="link" aria-label="Edit {{ $product->name }}">Edit</a>
                                        @endcan
                                        @can('delete', $product)
                                            <button type="button" class="ml-4 font-medium text-red-700 hover:underline" aria-label="Archive {{ $product->name }}"
                                                data-action="{{ route('products.destroy', $product) }}" data-name="{{ $product->name }}"
                                                @click="action = $el.dataset.action; name = $el.dataset.name; $dispatch('open-modal', 'archive-product')">Archive</button>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $products->links() }}</div>
            @endif
        @endif

        <x-modal name="archive-product" maxWidth="md" focusable>
            <form :action="action" method="POST" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold">Archive <span x-text="name"></span>?</h2>
                <p class="mt-2 text-sm text-slate-600">It disappears from products and inventory. Its stock history is kept, and you can restore it at any time.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button @click="$dispatch('close')">Cancel</x-secondary-button>
                    <x-danger-button>Archive product</x-danger-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
