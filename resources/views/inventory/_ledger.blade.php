{{-- Movement table. Expects $transactions (paginator) and $showProduct. --}}
@if ($transactions->isEmpty())
    <x-empty-state title="No stock movements found">{{ $emptyText ?? 'Movements appear here as soon as stock is added or used.' }}</x-empty-state>
@else
    <div class="relative overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    @if ($showProduct)
                        <th scope="col">Product</th>
                    @endif
                    <th scope="col">Type</th>
                    <th scope="col" class="num">Quantity</th>
                    <th scope="col" class="num">Balance</th>
                    <th scope="col">Recorded by</th>
                    <th scope="col">Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $movement)
                    <tr>
                        <td class="whitespace-nowrap">{{ $movement->created_at->format('j M Y, H:i') }}</td>
                        @if ($showProduct)
                            <td class="min-w-44"><a href="{{ route('products.show', $movement->product) }}" class="font-medium text-slate-900 hover:text-brand-700 hover:underline">{{ $movement->product->name }}</a></td>
                        @endif
                        <td class="whitespace-nowrap">{{ $movement->type->label() }}</td>
                        <td class="num"><x-movement-quantity :movement="$movement" /></td>
                        <td class="num">{{ $movement->balance_after === null ? '–' : number_format($movement->balance_after) }}</td>
                        <td class="whitespace-nowrap">{{ $movement->user?->name ?? '–' }}</td>
                        <td class="min-w-40">{{ $movement->notes ?? '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($transactions->hasPages())
        <div class="border-t border-slate-200 px-5 py-4">{{ $transactions->links() }}</div>
    @endif
@endif
