@foreach (['success' => ['check', 'border-emerald-200 bg-emerald-50 text-emerald-900'], 'error' => ['alert', 'border-red-200 bg-red-50 text-red-900']] as $key => [$icon, $colors])
    @if (session($key))
        <div x-data="{ open: true }" x-show="open" role="{{ $key === 'error' ? 'alert' : 'status' }}" class="mb-6 flex items-center gap-3 rounded-lg border px-4 py-3 text-sm {{ $colors }}">
            <x-icon :name="$icon" />
            <p class="grow">{{ session($key) }}</p>
            <button type="button" @click="open = false" aria-label="Dismiss message" class="rounded p-1 hover:bg-black/5">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach
