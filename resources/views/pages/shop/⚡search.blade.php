<?php

use App\Enums\SellerStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Pencarian')] class extends Component {
    private const STORE_LIMIT = 6;

    private const PRODUCT_LIMIT = 12;

    #[Url]
    public string $search = '';

    #[Computed]
    public function term(): string
    {
        return trim($this->search);
    }

    private function like(): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->term).'%';
    }

    /**
     * Toko yang sudah disetujui dan namanya cocok.
     *
     * @return Collection<int, SellerProfile>
     */
    #[Computed]
    public function stores(): Collection
    {
        if ($this->term === '') {
            return new Collection;
        }

        return SellerProfile::query()
            ->where('status', SellerStatus::Approved->value)
            ->where('store_name', 'like', $this->like())
            ->orderBy('store_name')
            ->limit(self::STORE_LIMIT)
            ->get();
    }

    #[Computed]
    public function storeTotal(): int
    {
        if ($this->term === '') {
            return 0;
        }

        return SellerProfile::query()
            ->where('status', SellerStatus::Approved->value)
            ->where('store_name', 'like', $this->like())
            ->count();
    }

    /**
     * Jumlah produk yang tampil di tiap toko hasil pencarian.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function productCounts(): array
    {
        return Product::query()
            ->active()
            ->whereIn('seller_profile_id', $this->stores->pluck('id')->all())
            ->toBase()
            ->selectRaw('seller_profile_id, count(*) as total')
            ->groupBy('seller_profile_id')
            ->pluck('total', 'seller_profile_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        if ($this->term === '') {
            return new Collection;
        }

        return Product::query()
            ->active()
            ->with('category')
            ->where('name', 'like', $this->like())
            ->latest('id')
            ->limit(self::PRODUCT_LIMIT)
            ->get();
    }

    #[Computed]
    public function productTotal(): int
    {
        if ($this->term === '') {
            return 0;
        }

        return Product::query()
            ->active()
            ->where('name', 'like', $this->like())
            ->count();
    }
}; ?>

<div class="space-y-10">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                @if ($this->term !== '')
                    Hasil untuk "{{ $this->term }}"
                @else
                    Pencarian
                @endif
            </h1>

            @if ($this->term !== '')
                <p class="mt-2 text-sm text-slate-500">{{ $this->storeTotal }} toko &middot; {{ $this->productTotal }} produk</p>
            @endif
        </div>

        <div class="w-full sm:w-72">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari produk atau toko..."
                autofocus
            />
        </div>
    </div>

    @if ($this->term === '')
        <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="magnifying-glass" class="mx-auto size-10 text-slate-400" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Cari produk atau toko</p>
            <p class="mt-1 text-sm text-slate-500">Ketik nama produk atau nama toko di kolom di atas.</p>
        </div>
    @elseif ($this->stores->isEmpty() && $this->products->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="magnifying-glass" class="mx-auto size-10 text-slate-400" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Tidak ada hasil</p>
            <p class="mt-1 text-sm text-slate-500">Tidak ada toko atau produk yang cocok. Coba kata kunci lain.</p>
        </div>
    @else
        {{-- Toko --}}
        @if ($this->stores->isNotEmpty())
            <section class="space-y-5">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Toko</h2>

                    @if ($this->storeTotal > $this->stores->count())
                        <a href="{{ route('stores', ['search' => $this->term]) }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-800 hover:underline dark:text-blue-400">
                            Lihat semua {{ $this->storeTotal }} toko &rarr;
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->stores as $store)
                        <a
                            href="{{ route('store.show', $store->slug) }}"
                            wire:navigate
                            wire:key="store-{{ $store->id }}"
                            class="group flex min-w-0 items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300 hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-blue-500"
                        >
                            <x-shop.store-avatar :seller="$store" size="size-14 text-lg" />

                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold text-blue-950 group-hover:text-blue-800 dark:text-white dark:group-hover:text-blue-400">{{ $store->store_name }}</div>
                                <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $store->description }}</p>
                                <div class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-blue-800 dark:text-blue-400">
                                    <flux:icon name="cube" class="size-4" />
                                    {{ $this->productCounts[$store->id] ?? 0 }} produk
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Produk --}}
        @if ($this->products->isNotEmpty())
            <section class="space-y-5">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Produk</h2>

                    @if ($this->productTotal > $this->products->count())
                        <a href="{{ route('products', ['search' => $this->term]) }}" wire:navigate class="shrink-0 text-sm font-medium text-blue-800 hover:underline dark:text-blue-400">
                            Lihat semua {{ $this->productTotal }} produk &rarr;
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($this->products as $product)
                        <x-shop.product-card :product="$product" wire:key="product-{{ $product->id }}" />
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>