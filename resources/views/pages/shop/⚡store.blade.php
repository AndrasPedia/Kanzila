<?php

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\StoreReview;
use App\Services\StoreReviewService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Toko')] class extends Component {
    private const PAGE_SIZE = 12;

    private const MAX_ITEMS = 120;

    private const REVIEW_STEP = 5;

    private const MAX_REVIEWS = 50;

    #[Locked]
    public int $sellerId;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort = 'latest';

    #[Locked]
    public int $perPage = self::PAGE_SIZE;

    #[Locked]
    public int $reviewLimit = self::REVIEW_STEP;

    public function mount(string $slug): void
    {
        $profile = SellerProfile::query()->where('slug', $slug)->first();

        // Toko yang belum disetujui atau sedang ditangguhkan diperlakukan seolah tidak ada.
        abort_unless($profile !== null && $profile->isApproved(), 404);

        $this->sellerId = $profile->id;
    }

    public function updatedSearch(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    public function updatedSort(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + self::PAGE_SIZE, self::MAX_ITEMS);
    }

    public function loadMoreReviews(): void
    {
        $this->reviewLimit = min($this->reviewLimit + self::REVIEW_STEP, self::MAX_REVIEWS);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'sort']);
        $this->perPage = self::PAGE_SIZE;
    }

    #[Computed]
    public function profile(): SellerProfile
    {
        $profile = SellerProfile::query()->findOrFail($this->sellerId);

        abort_unless($profile->isApproved(), 404);

        return $profile;
    }

    /**
     * @return array{average: float, count: int}
     */
    #[Computed]
    public function rating(): array
    {
        return app(StoreReviewService::class)->summary($this->profile);
    }

    /**
     * @return Collection<int, StoreReview>
     */
    #[Computed]
    public function reviews(): Collection
    {
        return StoreReview::query()
            ->where('seller_profile_id', $this->sellerId)
            ->with('user:id,name')
            ->latest('id')
            ->limit(min($this->reviewLimit, self::MAX_REVIEWS))
            ->get();
    }

    #[Computed]
    public function hasMoreReviews(): bool
    {
        return $this->reviews->count() < $this->rating['count']
            && $this->reviewLimit < self::MAX_REVIEWS;
    }

    /**
     * @return Builder<Product>
     */
    protected function baseQuery(): Builder
    {
        $keyword = trim($this->search);

        return Product::query()
            ->active()
            ->where('seller_profile_id', $this->sellerId)
            ->when($keyword !== '', fn ($query) => $query->where('name', 'like', '%'.$keyword.'%'));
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
    @php($profile = $this->profile)
    @php($rating = $this->rating)

    <nav class="text-sm text-blue-800 dark:text-blue-400">
        <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
        <span class="text-slate-500">/ Toko</span>
    </nav>

    {{-- Profil toko --}}
    <section class="flex flex-col gap-5 rounded-3xl bg-blue-50 p-6 sm:flex-row sm:items-center sm:p-8 dark:bg-zinc-800">
        <x-shop.store-avatar :seller="$profile" size="size-24 text-4xl" />

        <div class="min-w-0">
            <h1 class="text-3xl font-bold tracking-tight text-blue-950 sm:text-4xl dark:text-white">{{ $profile->store_name }}</h1>

            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                @if ($rating['count'] > 0)
                    <a href="#ulasan" class="inline-flex items-center gap-1 font-medium text-blue-950 hover:underline dark:text-white">
                        <flux:icon name="star" variant="solid" class="size-4 text-amber-400" />
                        {{ number_format($rating['average'], 1) }}
                        <span class="font-normal text-slate-500">({{ $rating['count'] }} ulasan)</span>
                    </a>
                @else
                    <span>Belum ada ulasan</span>
                @endif

                <span>&middot; {{ $this->total }} produk</span>
                <span>&middot; Bergabung sejak {{ ($profile->reviewed_at ?? $profile->created_at)?->format('d/m/Y') }}</span>
            </div>

            <p class="mt-3 max-w-2xl whitespace-pre-line text-blue-900/80 dark:text-zinc-300">{{ $profile->description }}</p>
        </div>
    </section>

    {{-- Produk --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Produk toko ini</h2>

        <div class="flex flex-wrap items-center gap-3">
            <div class="w-52">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Cari di toko ini..."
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

    @if ($this->products->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="magnifying-glass" class="mx-auto size-10 text-slate-400" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Produk tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-500">Toko ini belum punya produk yang cocok.</p>
            @if (trim($search) !== '')
                <flux:button class="mt-4" wire:click="resetFilters">Reset pencarian</flux:button>
            @endif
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

    {{-- Ulasan --}}
    <section id="ulasan" class="space-y-4 pt-4">
        <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Ulasan pembeli</h2>

        @if ($this->reviews->isEmpty())
            <p class="text-sm text-slate-500">Belum ada ulasan untuk toko ini.</p>
        @else
            <ul class="space-y-4">
                @foreach ($this->reviews as $review)
                    <li class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900" wire:key="review-{{ $review->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-0.5">
                                @foreach (range(1, 5) as $star)
                                    <flux:icon name="star" variant="solid" class="size-4 {{ $review->rating >= $star ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}" />
                                @endforeach
                            </div>

                            <div class="text-xs text-slate-500">
                                {{ \Illuminate\Support\Str::before($review->user->name, ' ') }} &middot; {{ $review->created_at?->format('d/m/Y') }}
                            </div>
                        </div>

                        @if ($review->comment)
                            <p class="mt-3 whitespace-pre-line text-sm text-blue-900/80 dark:text-zinc-300">{{ $review->comment }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($this->hasMoreReviews)
                <div class="text-center">
                    <button
                        type="button"
                        wire:click="loadMoreReviews"
                        wire:loading.attr="disabled"
                        wire:target="loadMoreReviews"
                        class="rounded-full border border-blue-950 px-6 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white disabled:opacity-60 dark:border-zinc-400 dark:text-white"
                    >
                        Lihat ulasan lainnya
                    </button>
                </div>
            @endif
        @endif
    </section>
</div>