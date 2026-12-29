<x-app-layout>
    <x-slot:title>Stock movements</x-slot>
    <x-slot:actions>
        <a href="{{ route('inventory.index') }}" class="btn-primary">Record movement</a>
    </x-slot>

    <div class="card overflow-hidden">
        <form method="GET" role="search" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            <div class="min-w-48 grow">
                <label for="search" class="label">Product</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Name or SKU" class="field">
            </div>
            <div class="w-36">
                <label for="type" class="label">Type</label>
                <select id="type" name="type" class="field">
                    <option value="">All types</option>
                    @foreach (App\Enums\MovementType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="from" class="label">From</label>
                <input type="date" id="from" name="from" value="{{ request('from') }}" class="field">
            </div>
            <div>
                <label for="to" class="label">To</label>
                <input type="date" id="to" name="to" value="{{ request('to') }}" class="field">
            </div>
            <button type="submit" class="btn-secondary">Apply</button>
            @if (request()->anyFilled(['search', 'type', 'from', 'to']))
                <a href="{{ route('inventory.transactions') }}" class="link py-2 text-sm">Clear</a>
            @endif
            @if ($errors->any())
                <p role="alert" class="w-full text-sm text-red-700">{{ $errors->first() }}</p>
            @endif
        </form>

        @include('inventory._ledger', ['showProduct' => true])
    </div>
</x-app-layout>
