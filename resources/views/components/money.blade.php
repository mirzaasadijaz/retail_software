@props(['amount', 'decimals' => 2])
<span {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>{{ config('retail.currency') }} {{ number_format((float) $amount, $decimals) }}</span>
