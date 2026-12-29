@props(['title'])

<div {{ $attributes->merge(['class' => 'px-6 py-14 text-center']) }}>
    <p class="font-semibold text-slate-900">{{ $title }}</p>
    <div class="mx-auto mt-1 max-w-sm text-sm text-slate-600">{{ $slot }}</div>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
