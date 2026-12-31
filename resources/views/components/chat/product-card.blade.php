@props(['product'])

@php
    $linkable = ! $product->trashed() && $product->isAvailable();
@endphp

<a
    @if ($linkable) href="{{ route('shop.product', $product->slug) }}" wire:navigate @endif
    {{ $attributes->merge(['class' => 'flex w-80 max-w-full items-center gap-5 rounded-2xl border border-blue-100 bg-white p-4 text-start text-blue-950 transition hover:bg-blue-50 sm:w-[26rem] dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700']) }}
>
    <div class="flex size-28 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 dark:bg-zinc-700">
        @if ($product->image_path)
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover">
        @else
            <flux:icon name="photo" class="size-10 text-blue-300" />
        @endif
    </div>

    <div class="min-w-0 flex-1">
        <div class="line-clamp-2 text-lg font-semibold">{{ $product->name }}</div>
        <div class="mt-1 text-base font-semibold text-blue-800 dark:text-blue-400">
            <x-shop.price :product="$product" />
        </div>
    </div>
</a>