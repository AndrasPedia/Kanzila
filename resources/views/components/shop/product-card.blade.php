@props(['product'])

<a
    href="{{ route('shop.product', $product->slug) }}"
    wire:navigate
    class="group flex flex-col"
>
    <div class="relative aspect-square overflow-hidden rounded-2xl bg-blue-50 dark:bg-zinc-800">
        @if ($product->image_path)
            <img
                src="{{ $product->imageUrl() }}"
                alt="{{ $product->name }}"
                loading="lazy"
                class="size-full object-cover transition duration-300 group-hover:scale-105"
            >
        @else
            <div class="flex size-full items-center justify-center">
                <flux:icon name="photo" class="size-12 text-blue-300" />
            </div>
        @endif

        @if ($product->isOutOfStock())
            <div class="absolute inset-0 flex items-center justify-center bg-white/70 dark:bg-black/60">
                <flux:badge color="red">Stok habis</flux:badge>
            </div>
        @else
            @if ($product->is_featured)
                <div class="absolute start-3 top-3">
                    <span class="rounded-full bg-blue-800 px-2.5 py-1 text-[11px] font-semibold text-white">Unggulan</span>
                </div>
            @endif

            @if ($product->hasDiscount())
                <div class="absolute end-3 top-3">
                    <span class="rounded-full bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white">{{ $product->discountLabel() }}</span>
                </div>
            @endif
        @endif
    </div>

    <div class="mt-3 flex flex-1 flex-col gap-0.5">
        <span class="text-xs text-slate-500">{{ $product->category->name }}</span>
        <h3 class="line-clamp-2 font-medium text-blue-950 dark:text-white">{{ $product->name }}</h3>
        <div class="mt-1 font-semibold text-blue-800 dark:text-blue-400">
            <x-shop.price :product="$product" />
        </div>
    </div>
</a>