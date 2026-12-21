@props(['product', 'badge' => false])

@if ($product->hasDiscount())
    <span {{ $attributes->class('inline-flex flex-wrap items-baseline gap-x-2') }}>
        <span>{{ \App\Support\Rupiah::format($product->effectivePrice()) }}</span>
        <span class="text-[0.8em] font-normal text-slate-400 line-through">{{ \App\Support\Rupiah::format($product->price) }}</span>

        @if ($badge)
            <span class="rounded-full bg-red-100 px-2 py-0.5 text-[0.7em] font-semibold text-red-600">{{ $product->discountLabel() }}</span>
        @endif
    </span>
@else
    <span {{ $attributes }}>{{ \App\Support\Rupiah::format($product->price) }}</span>
@endif