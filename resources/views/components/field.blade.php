{{-- Label, hint and validation message around one form control. The control must use the same id as "name". --}}
@props(['name', 'label', 'required' => false, 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="label">
        {{ $label }}
        @unless ($required)
            <span class="font-normal text-slate-500">(optional)</span>
        @endunless
    </label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
