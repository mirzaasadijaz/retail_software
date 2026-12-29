<x-app-layout>
    <x-slot:title>Edit {{ $product->name }}</x-slot>

    <form action="{{ route('products.update', $product) }}" method="POST" class="card max-w-2xl">
        @method('PUT')
        @include('products._form')
    </form>
</x-app-layout>
