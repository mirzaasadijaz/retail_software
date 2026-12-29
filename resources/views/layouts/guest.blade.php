<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.head', ['title' => $title ?? null])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <div class="flex items-center gap-3 text-xl font-semibold">
                <x-application-logo class="h-10 w-10" />
                {{ config('app.name') }}
            </div>

            <div class="card mt-8 w-full max-w-sm p-6 sm:p-8">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
