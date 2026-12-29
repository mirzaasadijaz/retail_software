@props(['movement'])

@php($in = $movement->type === \App\Enums\MovementType::Add)

<span {{ $attributes->merge(['class' => 'whitespace-nowrap font-semibold tabular-nums '.($in ? 'text-emerald-700' : 'text-red-700')]) }}>{{ $in ? '+' : '−' }}{{ number_format($movement->quantity) }}</span>
