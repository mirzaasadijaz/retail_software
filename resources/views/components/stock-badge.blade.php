@props(['status'])

@php
    $colors = match ($status) {
        \App\Enums\StockStatus::InStock => 'bg-emerald-50 text-emerald-800',
        \App\Enums\StockStatus::Low => 'bg-amber-50 text-amber-800',
        \App\Enums\StockStatus::Out => 'bg-red-50 text-red-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium $colors"]) }}>{{ $status->label() }}</span>
