@php($selected = old('product_id', request('product')))

<x-app-layout>
    <x-slot:title>Inventory</x-slot>
    <x-slot:actions>
        <a href="{{ route('inventory.transactions') }}" class="btn-secondary">View all movements</a>
    </x-slot>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <form action="{{ route('inventory.store') }}" method="POST" class="card space-y-5 p-5">
            <h2 class="font-semibold">Record a movement</h2>

            <x-field name="product_id" label="Product" required>
                <select id="product_id" name="product_id" required class="field" @error('product_id') aria-invalid="true" aria-describedby="product_id-error" @enderror>
                    <option value="">Select a product</option>
                    @foreach ($options as $option)
                        <option value="{{ $option->id }}" @selected((string) $selected === (string) $option->id)>{{ $option->name }} ({{ $option->quantity }} in stock)</option>
                    @endforeach
                </select>
            </x-field>

            <fieldset>
                <legend class="label">Movement type</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (App\Enums\MovementType::cases() as $type)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                            <input type="radio" name="type" value="{{ $type->value }}" required @checked(old('type', 'add') === $type->value) class="border-slate-300 text-brand-600 focus:ring-brand-500">
                            {{ $type->label() }}
                        </label>
                    @endforeach
                </div>
                @error('type')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-field name="quantity" label="Quantity" required>
                <input type="number" id="quantity" name="quantity" value="{{ old('quantity') }}" required min="1" max="{{ config('retail.max_quantity') }}" step="1" class="field"
                    @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
            </x-field>

            <x-field name="notes" label="Notes">
                <input type="text" id="notes" name="notes" value="{{ old('notes') }}" maxlength="500" placeholder="Delivery, sale, damage…" class="field"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>
            </x-field>

            <x-primary-button class="w-full">Record movement</x-primary-button>
            @csrf
        </form>

        <section class="card overflow-hidden lg:col-span-2" aria-labelledby="levels">
            <h2 id="levels" class="px-5 pt-5 font-semibold">Current stock</h2>
            <form method="GET" role="search" class="flex flex-wrap items-end gap-3 border-b border-slate-200 px-5 pb-4 pt-3">
                <div class="min-w-40 grow">
                    <label for="search" class="sr-only">Search by name or SKU</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Name or SKU" class="field">
                </div>
                <div class="w-36">
                    <label for="status" class="sr-only">Stock level</label>
                    <select id="status" name="status" class="field">
                        <option value="">All levels</option>
                        @foreach (App\Enums\StockStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-secondary">Apply</button>
                @if (request()->anyFilled(['search', 'status']))
                    <a href="{{ route('inventory.index') }}" class="link py-2 text-sm">Clear</a>
                @endif
            </form>

            @if ($products->isEmpty())
                <x-empty-state title="No products found">
                    @if (request()->anyFilled(['search', 'status']))
                        Try a different search, or clear the filters.
                    @else
                        Stock levels appear here once products have been added.
                    @endif
                </x-empty-state>
            @else
                <div class="relative overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col">Stock</th>
                                <th scope="col" class="num">Quantity</th>
                                <th scope="col" class="num">Stock value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td>
                                        <a href="{{ route('products.show', $product) }}" class="font-medium text-slate-900 hover:text-brand-700 hover:underline">{{ $product->name }}</a>
                                        <span class="block text-xs text-slate-500">{{ $product->sku ?? 'No SKU' }}</span>
                                    </td>
                                    <td><x-stock-badge :status="$product->stockStatus()" /></td>
                                    <td class="num">{{ number_format($product->quantity) }}</td>
                                    <td class="num"><x-money :amount="$product->net_total" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($products->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">{{ $products->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
