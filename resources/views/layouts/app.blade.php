<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.head', ['title' => $title ?? null])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased" x-data="{ nav: false }" @keydown.escape.window="nav = false">
        <a href="#main" class="sr-only z-50 rounded-lg bg-white px-4 py-2 font-semibold text-brand-700 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

        @include('layouts.navigation')

        <div class="lg:pl-60">
            <header class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 pt-6 sm:px-8 lg:pt-9">
                <div class="min-w-0">
                    <h1 class="break-words text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                    @isset($subtitle)
                        <p class="mt-1 text-sm text-slate-600">{{ $subtitle }}</p>
                    @endisset
                </div>
                @isset($actions)
                    <div class="flex flex-wrap gap-3">{{ $actions }}</div>
                @endisset
            </header>

            <main id="main" class="mx-auto max-w-6xl px-4 py-6 sm:px-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
