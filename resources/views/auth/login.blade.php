<x-guest-layout>
    <x-slot:title>Log in</x-slot>

    <h1 class="mb-6 text-lg font-semibold">Log in to your account</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        <x-field name="email" label="Email" required>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        </x-field>

        <x-field name="password" label="Password" required>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="field"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        </x-field>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Remember me
        </label>

        <x-primary-button class="w-full">Log in</x-primary-button>
        @csrf
    </form>
</x-guest-layout>
