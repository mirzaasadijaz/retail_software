{{-- Shared by create and edit. $product is null when creating. --}}
@csrf

<div class="space-y-5 p-5 sm:p-6">
    <x-field name="name" label="Product name" required>
        <input type="text" id="name" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255" class="field"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    </x-field>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-field name="sku" label="SKU">
            <input type="text" id="sku" name="sku" value="{{ old('sku', $product?->sku) }}" maxlength="100" class="field"
                @error('sku') aria-invalid="true" aria-describedby="sku-error" @enderror>
        </x-field>

        <x-field name="price" :label="'Price ('.config('retail.currency').')'" required>
            <input type="number" id="price" name="price" value="{{ old('price', $product?->price) }}" required min="0" max="{{ config('retail.max_price') }}" step="0.01" inputmode="decimal" class="field"
                @error('price') aria-invalid="true" aria-describedby="price-error" @enderror>
        </x-field>
    </div>

    @if ($product)
        <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
            {{ number_format($product->quantity) }} units in stock. To change this,
            <a href="{{ route('inventory.index', ['product' => $product->id]) }}" class="link">record a stock movement</a>.
        </div>
    @else
        <x-field name="quantity" label="Opening stock" required hint="Recorded as the first stock movement for this product.">
            <input type="number" id="quantity" name="quantity" value="{{ old('quantity', 0) }}" required min="0" max="{{ config('retail.max_quantity') }}" step="1" class="field"
                @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
        </x-field>
    @endif

    <x-field name="description" label="Description">
        <textarea id="description" name="description" rows="4" maxlength="2000" class="field"
            @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $product?->description) }}</textarea>
    </x-field>
</div>

<div class="flex justify-end gap-3 border-t border-slate-200 px-5 py-4 sm:px-6">
    <a href="{{ route('products.index') }}" class="btn-secondary">Cancel</a>
    <x-primary-button>{{ $product ? 'Update product' : 'Create product' }}</x-primary-button>
</div>
