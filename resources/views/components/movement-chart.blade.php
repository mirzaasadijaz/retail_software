@php($percent = fn (int $value) => round($value / $ceiling * 100, 2))

<div>
    <div class="flex gap-5 text-sm text-slate-600">
        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-series-in"></span>Stock in</span>
        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-series-out"></span>Stock out</span>
    </div>

    <div class="mt-5 flex" aria-hidden="true">
        <div class="relative h-48 w-10 shrink-0 text-right text-xs tabular-nums text-slate-500">
            @for ($tick = 0; $tick <= $ceiling; $tick += $step)
                <span class="absolute right-2 translate-y-1/2" style="bottom: {{ $percent($tick) }}%">{{ $ceiling >= 10000 ? Number::abbreviate($tick, maxPrecision: 1) : number_format($tick) }}</span>
            @endfor
        </div>

        <div class="min-w-0 grow">
            <div class="relative h-48">
                @for ($tick = 0; $tick <= $ceiling; $tick += $step)
                    <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $percent($tick) }}%"></div>
                @endfor

                <div class="absolute inset-0 flex">
                    @foreach ($days as $day)
                        <div class="group relative flex flex-1 items-end justify-center gap-0.5 hover:bg-slate-100/70">
                            <div class="w-full max-w-3 rounded-t bg-series-in" style="height: {{ $percent($day['in']) }}%"></div>
                            <div class="w-full max-w-3 rounded-t bg-series-out" style="height: {{ $percent($day['out']) }}%"></div>
                            <div class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-lg bg-ink px-3 py-2 text-xs text-white group-hover:block {{ $loop->index < 3 ? 'left-0' : ($loop->remaining < 3 ? 'right-0' : '') }}">
                                <p class="font-semibold">{{ $day['date']->format('D j M') }}</p>
                                <p class="mt-1 tabular-nums">{{ number_format($day['in']) }} in</p>
                                <p class="tabular-nums">{{ number_format($day['out']) }} out</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-2 flex text-xs text-slate-500">
                @foreach ($days as $day)
                    <span class="flex-1 text-center {{ $loop->index % 2 ? 'max-sm:invisible' : '' }}">{{ $day['date']->format('j') }}<span class="{{ $loop->first || $day['date']->day === 1 ? 'block' : 'hidden' }}">{{ $day['date']->format('M') }}</span></span>
                @endforeach
            </div>
        </div>
    </div>

    <details class="mt-4 text-sm">
        <summary class="link w-fit cursor-pointer">Show as table</summary>
        <table class="mt-3 w-full max-w-sm text-left tabular-nums">
            <caption class="sr-only">Units moved per day</caption>
            <thead><tr class="text-slate-600"><th scope="col" class="py-1 font-medium">Day</th><th scope="col" class="text-right font-medium">In</th><th scope="col" class="text-right font-medium">Out</th></tr></thead>
            <tbody>
                @foreach ($days as $day)
                    <tr><th scope="row" class="py-0.5 font-normal">{{ $day['date']->format('D j M') }}</th><td class="text-right">{{ number_format($day['in']) }}</td><td class="text-right">{{ number_format($day['out']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</div>
