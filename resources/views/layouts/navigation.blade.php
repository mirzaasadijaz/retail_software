{{-- Top bar, small screens only --}}
<div class="flex h-14 items-center justify-between bg-ink px-4 text-white lg:hidden">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-semibold">
        <x-application-logo class="h-7 w-7" />
        {{ config('app.name') }}
    </a>
    <button type="button" @click="nav = true" :aria-expanded="nav" aria-controls="sidebar" aria-label="Open menu" class="rounded-lg p-2 hover:bg-ink-soft">
        <x-icon name="menu" />
    </button>
</div>

<div x-cloak x-show="nav" x-transition.opacity @click="nav = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

{{-- "invisible" keeps the closed mobile menu out of the tab order --}}
<aside id="sidebar"
    :class="{ '-translate-x-full invisible': ! nav }"
    class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-ink text-white transition-transform duration-200 -translate-x-full invisible lg:visible lg:translate-x-0">
    <div class="flex h-16 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-semibold">
            <x-application-logo class="h-8 w-8" />
            {{ config('app.name') }}
        </a>
        <button type="button" @click="nav = false" aria-label="Close menu" class="-mr-2 rounded-lg p-2 hover:bg-ink-soft lg:hidden">
            <x-icon name="close" />
        </button>
    </div>

    <nav aria-label="Main" class="grow space-y-1 px-3 py-4">
        <x-nav-item icon="dashboard" :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-nav-item>
        <x-nav-item icon="products" :href="route('products.index')" :active="request()->routeIs('products.*')">Products</x-nav-item>
        <x-nav-item icon="inventory" :href="route('inventory.index')" :active="request()->routeIs('inventory.index')">Inventory</x-nav-item>
        <x-nav-item icon="transactions" :href="route('inventory.transactions')" :active="request()->routeIs('inventory.transactions')">Stock movements</x-nav-item>
    </nav>

    <div class="space-y-1 border-t border-ink-line px-3 py-4">
        <div class="px-3 pb-2">
            <p class="truncate text-sm font-medium">{{ Auth::user()->name }}</p>
            <p class="text-xs text-slate-400">{{ Auth::user()->role->label() }}</p>
        </div>
        <x-nav-item icon="profile" :href="route('profile.edit')" :active="request()->routeIs('profile.*')">Profile</x-nav-item>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-ink-soft hover:text-white">
                <x-icon name="logout" />
                Log out
            </button>
        </form>
    </div>
</aside>
