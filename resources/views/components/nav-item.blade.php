@props(['active' => false, 'icon'])

<a @if ($active) aria-current="page" @endif {{ $attributes->class([
    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
    'bg-ink-soft text-white' => $active,
    'text-slate-300 hover:bg-ink-soft hover:text-white' => ! $active,
]) }}>
    <x-icon :name="$icon" />
    {{ $slot }}
</a>
