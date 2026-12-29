<x-app-layout>
    <x-slot:title>Add product</x-slot>

    <form action="{{ route('products.store') }}" method="POST" class="card max-w-2xl">
        @include('products._form', ['product' => null])
    </form>
</x-app-layout>
