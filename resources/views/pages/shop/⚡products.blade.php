<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Produk')] class extends Component {
    private const PAGE_SIZE = 12;

    private const MAX_ITEMS = 120;

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $sort = 'latest';

    #[Locked]
    public int $perPage = self::PAGE_SIZE;

    public function updatedSearch(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    public function updatedSort(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    public function selectCategory(string $slug): void
    {
        $this->category = $slug;
        $this->perPage = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + self::PAGE_SIZE, self::MAX_ITEMS);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'category', 'sort']);
        $this->perPage = self::PAGE_SIZE;
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Product>
     */
    protected function baseQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $keyword = trim($this->search);

        return Product::query()
            ->active()
            ->when($keyword !== '', fn ($q) => $q->where('name', 'like', '%'.$keyword.'%'))
            ->when($this->category !== '', fn ($q) => $q->whereHas(
                'category',
                fn ($c) => $c->where('slug', $this->category),
            ));
    }

    #[Computed]
    public function total(): int
    {
        return $this->baseQuery()->count();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        $query = $this->baseQuery()->with('category');

        match ($this->sort) {
            'price_asc' => $query->orderByEffectivePrice('asc')->orderByDesc('id'),
            'price_desc' => $query->orderByEffectivePrice('desc')->orderByDesc('id'),
            default => $query->latest('id'),
        };

        return $query->limit(min($this->perPage, self::MAX_ITEMS))->get();
    }

    #[Computed]
    public function hasMore(): bool
    {
        return $this->products->count() < $this->total
            && $this->perPage < self::MAX_ITEMS;
    }
}; ?>

<div class="space-y-8">
    <nav class="text-sm text-blue-800 dark:text-blue-400">
        <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
        <span class="text-slate-500">/ Produk</span>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                @if (trim($search) !== '')
                    Hasil untuk "{{ trim($search) }}"
                @else
                    Semua produk
                @endif
            </h1>
            <p class="mt-2 text-sm text-slate-500">{{ $this->total }} produk</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="w-52">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Cari produk..."
                />
            </div>

            <select
                wire:model.live="sort"
                aria-label="Urutkan produk"
                class="h-10 rounded-full border border-slate-300 bg-white px-5 text-sm text-blue-950 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200"
            >
                <option value="latest">Urutkan: Terbaru</option>
                <option value="price_asc">Urutkan: Harga terendah</option>
                <option value="price_desc">Urutkan: Harga tertinggi</option>
            </select>
        </div>
    </div>

    {{-- Chip kategori --}}
    <div class="flex flex-wrap gap-3">
        <button
            type="button"
            wire:click="selectCategory('')"
            @class([
                'rounded-full border px-5 py-2 text-sm font-medium transition',
                'border-blue-800 bg-blue-800 text-white' => $category === '',
                'border-slate-300 bg-white text-blue-950 hover:border-blue-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200' => $category !== '',
            ])
        >
            Semua
        </button>

        @foreach ($this->categories as $item)
            <button
                type="button"
                wire:key="chip-{{ $item->id }}"
                wire:click="selectCategory('{{ $item->slug }}')"
                @class([
                    'rounded-full border px-5 py-2 text-sm font-medium transition',
                    'border-blue-800 bg-blue-800 text-white' => $category === $item->slug,
                    'border-slate-300 bg-white text-blue-950 hover:border-blue-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200' => $category !== $item->slug,
                ])
            >
                {{ $item->name }}
            </button>
        @endforeach
    </div>

    @if ($this->products->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="magnifying-glass" class="mx-auto size-10 text-slate-400" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Produk tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain atau ganti kategori.</p>
            <flux:button class="mt-4" wire:click="resetFilters">Reset filter</flux:button>
        </div>
    @else
        <div class="grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($this->products as $product)
                <x-shop.product-card :product="$product" wire:key="product-{{ $product->id }}" />
            @endforeach
        </div>

        @if ($this->hasMore)
            <div class="pt-4 text-center">
                <button
                    type="button"
                    wire:click="loadMore"
                    wire:loading.attr="disabled"
                    wire:target="loadMore"
                    class="rounded-full border border-blue-950 px-8 py-3 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white disabled:opacity-60 dark:border-zinc-400 dark:text-white dark:hover:bg-white dark:hover:text-blue-950"
                >
                    Muat lebih banyak
                </button>
            </div>
        @endif
    @endif
</div>