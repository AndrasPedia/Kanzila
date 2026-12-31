<?php

use App\Models\Product;
use App\Models\Review;
use App\Services\CartService;
use App\Services\FavoriteService;
use App\Services\ReviewService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Detail Produk')] class extends Component {
    #[Locked]
    public int $productId;

    #[Locked]
    public int $reviewLimit = 5;

    public int $quantity = 1;

    public int $rating = 0;

    public string $comment = '';

    public function mount(Product $product): void
    {
        abort_unless($product->isAvailable(), 404);

        $this->productId = $product->id;

        // Jika pelanggan sudah pernah mengulas, formulir langsung terisi ulasannya.
        $mine = $this->myReview;

        if ($mine) {
            $this->rating = $mine->rating;
            $this->comment = $mine->comment ?? '';
        }
    }

    #[Computed]
    public function product(): Product
    {
        return Product::query()
            ->active()
            ->with([
                'category',
                'images',
                'seller' => fn ($query) => $query->withAvg('reviews', 'rating')->withCount('reviews'),
            ])
            ->findOrFail($this->productId);
    }

    /**
     * Alamat semua foto: foto utama dulu, lalu foto tambahan.
     *
     * @return list<string>
     */
    #[Computed]
    public function gallery(): array
    {
        $urls = [];

        if ($this->product->image_path) {
            $urls[] = $this->product->imageUrl();
        }

        foreach ($this->product->images as $image) {
            $urls[] = $image->url();
        }

        return $urls;
    }

    #[Computed]
    public function related(): Collection
    {
        return Product::query()
            ->active()
            ->with('category')
            ->where('category_id', $this->product->category_id)
            ->whereKeyNot($this->product->id)
            ->latest('id')
            ->limit(4)
            ->get();
    }

    #[Computed]
    public function isFavorite(): bool
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin()) {
            return false;
        }

        return app(FavoriteService::class)->isFavorite($user->id, $this->product->id);
    }

    /**
     * @return array{count: int, average: float}
     */
    #[Computed]
    public function ratingSummary(): array
    {
        return app(ReviewService::class)->summary($this->productId);
    }

    #[Computed]
    public function reviews(): Collection
    {
        return Review::query()
            ->where('product_id', $this->productId)
            ->with('user:id,name')
            ->latest('id')
            ->limit($this->reviewLimit)
            ->get();
    }

    #[Computed]
    public function myReview(): ?Review
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        return Review::query()
            ->where('user_id', $user->id)
            ->where('product_id', $this->productId)
            ->first();
    }

    #[Computed]
    public function canReview(): bool
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin()) {
            return false;
        }

        return app(ReviewService::class)->canReview($user->id, $this->productId);
    }

    public function showMoreReviews(): void
    {
        $this->reviewLimit += 5;

        unset($this->reviews);
    }

    public function submitReview(): void
    {
        $user = Auth::user();

        if (! $user) {
            session(['url.intended' => route('shop.product', $this->product->slug).'#ulasan']);
            $this->redirectRoute('login');

            return;
        }

        if ($user->isAdmin()) {
            Flux::toast(variant: 'warning', text: 'Akun Admin tidak dapat menulis ulasan. Gunakan akun User.');

            return;
        }

        $this->validate(
            [
                'rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
                'rating.between' => 'Pilih rating 1 sampai 5 bintang.',
            ],
            ['comment' => 'ulasan'],
        );

        try {
            app(ReviewService::class)->submit(
                $user->id,
                $this->productId,
                $this->rating,
                trim($this->comment) ?: null,
            );
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->reviews, $this->ratingSummary, $this->myReview);

        Flux::toast(variant: 'success', text: 'Terima kasih! Ulasanmu tersimpan.');
    }

    public function increaseQuantity(): void
    {
        if ($this->quantity < $this->product->stock) {
            $this->quantity++;
        }
    }

    public function decreaseQuantity(): void
    {
        if ($this->quantity > 1) {
            $this->quantity--;
        }
    }

    public function toggleFavorite(): void
    {
        $user = Auth::user();

        // Pengunjung diarahkan login, lalu kembali ke halaman produk ini.
        if (! $user) {
            session(['url.intended' => route('shop.product', $this->product->slug)]);
            $this->redirectRoute('login');

            return;
        }

        if ($user->isAdmin()) {
            Flux::toast(variant: 'warning', text: 'Akun Admin tidak punya daftar favorit. Gunakan akun User.');

            return;
        }

        $nowFavorite = app(FavoriteService::class)->toggle($user->id, $this->product->id);

        unset($this->isFavorite);

        Flux::toast(
            variant: 'success',
            text: $nowFavorite ? 'Ditambahkan ke favorit.' : 'Dihapus dari favorit.',
        );
    }

        public function buyNow(): void
    {
        $user = Auth::user();

        if (! $user) {
            session(['url.intended' => route('shop.product', $this->product->slug)]);
            $this->redirectRoute('login');

            return;
        }

        if ($user->isAdmin()) {
            Flux::toast(variant: 'warning', text: 'Akun Admin tidak dapat berbelanja. Gunakan akun User.');

            return;
        }

        $product = Product::query()->active()->find($this->productId);

        if (! $product) {
            Flux::toast(variant: 'danger', text: 'Produk ini sudah tidak tersedia.');

            return;
        }

        if ($product->isOwnedBy($user)) {
            Flux::toast(variant: 'danger', text: 'Kamu tidak bisa membeli produk tokomu sendiri.');

            return;
        }

        if ($product->stock < 1) {
            Flux::toast(variant: 'danger', text: 'Stok produk ini habis.');

            return;
        }

        if ($this->quantity < 1 || $this->quantity > $product->stock) {
            Flux::toast(variant: 'danger', text: "Stok {$product->name} hanya tersisa {$product->stock}.");

            return;
        }

        // Disimpan di server (bukan di keranjang), jadi isi keranjang tidak berubah.
        session(['buy_now' => ['product_id' => $product->id, 'quantity' => $this->quantity]]);

        $this->redirectRoute('checkout', ['langsung' => 1], navigate: true);
    }
    public function addToCart(): void
    {
        $user = Auth::user();

        // Pengunjung diarahkan login, lalu kembali ke halaman produk ini.
        if (! $user) {
            session(['url.intended' => route('shop.product', $this->product->slug)]);
            $this->redirectRoute('login');

            return;
        }

        if ($user->isAdmin()) {
            Flux::toast(variant: 'warning', text: 'Akun Admin tidak dapat berbelanja. Gunakan akun User.');

            return;
        }

        try {
            app(CartService::class)->add($user, $this->product, $this->quantity);
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->quantity = 1;
        $this->dispatch('cart-updated');

        Flux::toast(variant: 'success', text: 'Produk ditambahkan ke keranjang.');
    }
}; ?>

<div class="space-y-14">
    @php($summary = $this->ratingSummary)

    <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <a href="{{ route('home') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">Beranda</a>
        <span>/</span>
        <a href="{{ route('products', ['category' => $this->product->category->slug]) }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">
            {{ $this->product->category->name }}
        </a>
        <span>/</span>
        <span class="truncate text-blue-950 dark:text-white">{{ $this->product->name }}</span>
    </nav>

    <div class="grid gap-10 md:grid-cols-2">
        {{-- Galeri --}}
        @php($gallery = $this->gallery)

        <div x-data="{ active: 0, images: @js($gallery) }" class="space-y-4">
            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-3xl bg-blue-50 dark:bg-zinc-800">
                @if ($gallery !== [])
                    <img :src="images[active]" src="{{ $gallery[0] }}" alt="{{ $this->product->name }}" class="size-full object-cover">
                @else
                    <flux:icon name="photo" class="size-20 text-blue-300" />
                @endif
            </div>

            @if (count($gallery) > 1)
                <div class="grid grid-cols-5 gap-3">
                    @foreach ($gallery as $index => $url)
                        <button
                            type="button"
                            wire:key="thumb-{{ $index }}"
                            @click="active = {{ $index }}"
                            :class="active === {{ $index }} ? 'ring-2 ring-blue-700' : 'opacity-70 hover:opacity-100'"
                            aria-label="Lihat foto {{ $index + 1 }}"
                            class="aspect-square overflow-hidden rounded-xl bg-blue-50 transition dark:bg-zinc-800"
                        >
                            <img src="{{ $url }}" alt="" loading="lazy" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800 dark:bg-zinc-800 dark:text-blue-400">
                    {{ $this->product->category->name }}
                </span>
                @if ($this->product->is_featured)
                    <span class="rounded-full bg-blue-800 px-3 py-1 text-xs font-semibold text-white">Unggulan</span>
                @endif
            </div>

            <div class="flex items-start justify-between gap-4">
                <h1 class="text-3xl font-bold tracking-tight text-blue-950 sm:text-4xl dark:text-white">{{ $this->product->name }}</h1>

                @unless (auth()->user()?->isAdmin())
                    <button
                        type="button"
                        wire:click="toggleFavorite"
                        wire:loading.attr="disabled"
                        wire:target="toggleFavorite"
                        aria-pressed="{{ $this->isFavorite ? 'true' : 'false' }}"
                        aria-label="{{ $this->isFavorite ? 'Hapus dari favorit' : 'Tambah ke favorit' }}"
                        class="flex size-11 shrink-0 items-center justify-center rounded-full border border-blue-100 bg-white transition hover:bg-blue-50 disabled:opacity-60 dark:border-zinc-600 dark:bg-zinc-900 dark:hover:bg-zinc-800"
                    >
                        @if ($this->isFavorite)
                            <flux:icon name="heart" variant="solid" class="size-6 text-red-500" />
                        @else
                            <flux:icon name="heart" class="size-6 text-blue-900/60 dark:text-zinc-300" />
                        @endif
                    </button>
                @endunless
            </div>

            <a href="#ulasan" class="inline-flex items-center gap-2 text-sm">
                @if ($summary['count'] > 0)
                    <x-shop.stars :rating="$summary['average']" />
                    <span class="font-semibold text-blue-950 dark:text-white">{{ number_format($summary['average'], 1, ',', '.') }}</span>
                    <span class="text-slate-500">({{ $summary['count'] }} ulasan)</span>
                @else
                    <span class="text-slate-500">Belum ada ulasan</span>
                @endif
            </a>

            @if ($this->product->seller)
                <p class="text-sm text-slate-500">
                    Dijual oleh
                    <a href="{{ route('store.show', $this->product->seller->slug) }}" wire:navigate class="font-semibold text-blue-950 hover:underline dark:text-white">{{ $this->product->seller->store_name }}</a>
                    @if ($this->product->seller->reviews_count > 0)
                        <span class="ms-2 inline-flex items-center gap-1 text-slate-500">
                            <flux:icon name="star" variant="solid" class="size-4 text-amber-400" />
                            {{ number_format((float) $this->product->seller->reviews_avg_rating, 1) }} ({{ $this->product->seller->reviews_count }})
                        </span>
                    @endif
                </p>
            @endif

            <div class="text-3xl font-bold text-blue-800 dark:text-blue-400">
                <x-shop.price :product="$this->product" :badge="true" />
            </div>

            <div>
                @if ($this->product->isOutOfStock())
                    <flux:badge color="red">Stok habis</flux:badge>
                @elseif ($this->product->isLowStock())
                    <flux:badge color="amber">Stok terbatas, tersisa {{ $this->product->stock }}</flux:badge>
                @else
                    <flux:badge color="green">Tersedia ({{ $this->product->stock }} stok)</flux:badge>
                @endif
            </div>

            @if ($this->product->isOutOfStock())
                <flux:button disabled>Stok habis</flux:button>
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center rounded-full border border-slate-300 dark:border-zinc-600">
                        <button
                            type="button"
                            wire:click="decreaseQuantity"
                            @disabled($quantity <= 1)
                            aria-label="Kurangi jumlah"
                            class="rounded-s-full px-4 py-3 text-slate-700 hover:bg-blue-50 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >
                            <flux:icon name="minus" class="size-4" />
                        </button>

                        <span class="w-10 text-center text-sm font-semibold text-blue-950 dark:text-white">{{ $quantity }}</span>

                        <button
                            type="button"
                            wire:click="increaseQuantity"
                            @disabled($quantity >= $this->product->stock)
                            aria-label="Tambah jumlah"
                            class="rounded-e-full px-4 py-3 text-slate-700 hover:bg-blue-50 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >
                            <flux:icon name="plus" class="size-4" />
                        </button>
                    </div>

                    <button
                        type="button"
                        wire:click="addToCart"
                        wire:loading.attr="disabled"
                        wire:target="addToCart"
                        class="inline-flex items-center gap-2 rounded-full border border-blue-800 bg-white px-6 py-3 text-sm font-semibold text-blue-800 transition hover:bg-blue-50 disabled:opacity-60 dark:bg-transparent dark:text-blue-400 dark:hover:bg-zinc-800"
                    >
                        <flux:icon name="shopping-cart" class="size-4" />
                        Tambah ke Keranjang
                    </button>

                    <button
                        type="button"
                        wire:click="buyNow"
                        wire:loading.attr="disabled"
                        wire:target="buyNow"
                        class="inline-flex items-center gap-2 rounded-full bg-blue-800 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-900 disabled:opacity-60"
                    >
                        <flux:icon name="bolt" class="size-4" />
                        Beli Sekarang
                    </button>
                </div>
            @endif

            @unless (auth()->user()?->isAdmin())
                <div>
                    <a
                        href="{{ route('chat', ['produk' => $this->product->slug]) }}"
                        wire:navigate
                        class="inline-flex items-center gap-2 rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-slate-50 dark:border-zinc-600 dark:text-white dark:hover:bg-zinc-800"
                    >
                        <flux:icon name="chat-bubble-left-right" class="size-4" />
                        Tanya Penjual
                    </a>
                </div>
            @endunless

            {{-- Akordeon --}}
            <div class="divide-y divide-blue-100 border-y border-blue-100 dark:divide-zinc-700 dark:border-zinc-700">
                <div x-data="{ open: true }">
                    <button type="button" @click="open = ! open" class="flex w-full items-center justify-between py-4 text-start font-semibold text-blue-950 dark:text-white">
                        Deskripsi
                        <span class="transition" :class="open && 'rotate-180'">
                            <flux:icon name="chevron-down" class="size-5" />
                        </span>
                    </button>

                    <div x-show="open" x-collapse>
                        <p class="whitespace-pre-line pb-4 text-slate-600 dark:text-zinc-400">{{ $this->product->description ?: 'Belum ada deskripsi untuk produk ini.' }}</p>
                    </div>
                </div>

                <div x-data="{ open: false }">
                    <button type="button" @click="open = ! open" class="flex w-full items-center justify-between py-4 text-start font-semibold text-blue-950 dark:text-white">
                        Informasi produk
                        <span class="transition" :class="open && 'rotate-180'">
                            <flux:icon name="chevron-down" class="size-5" />
                        </span>
                    </button>

                    <div x-show="open" x-collapse x-cloak>
                        <dl class="space-y-2 pb-4 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Kategori</dt>
                                <dd class="font-medium text-blue-950 dark:text-white">{{ $this->product->category->name }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Stok</dt>
                                <dd class="font-medium text-blue-950 dark:text-white">{{ $this->product->stock }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ulasan --}}
    <section id="ulasan" class="scroll-mt-24 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Ulasan pelanggan</h2>

            @if ($summary['count'] > 0)
                <div class="flex items-center gap-2">
                    <span class="text-3xl font-bold text-blue-950 dark:text-white">{{ number_format($summary['average'], 1, ',', '.') }}</span>
                    <div>
                        <x-shop.stars :rating="$summary['average']" size="size-5" />
                        <div class="text-xs text-slate-500">{{ $summary['count'] }} ulasan</div>
                    </div>
                </div>
            @endif
        </div>

        @if ($this->canReview)
            <form wire:submit="submitReview" novalidate class="space-y-4 rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="font-semibold text-blue-950 dark:text-white">
                    {{ $this->myReview ? 'Ubah ulasanmu' : 'Tulis ulasan' }}
                </div>

                <div class="flex items-center gap-1" role="group" aria-label="Pilih rating">
                    @foreach (range(1, 5) as $star)
                        <button
                            type="button"
                            wire:key="rate-{{ $star }}"
                            wire:click="$set('rating', {{ $star }})"
                            aria-label="{{ $star }} bintang"
                            aria-pressed="{{ $rating >= $star ? 'true' : 'false' }}"
                            class="rounded p-0.5 transition hover:scale-110"
                        >
                            <flux:icon
                                name="star"
                                variant="solid"
                                class="size-8 {{ $rating >= $star ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}"
                            />
                        </button>
                    @endforeach
                </div>

                <flux:error name="rating" />

                <flux:textarea wire:model="comment" rows="3" placeholder="Ceritakan pengalamanmu dengan produk ini (opsional)" />
                <flux:error name="comment" />

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="submitReview"
                    class="inline-flex items-center rounded-full bg-blue-800 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-900 disabled:opacity-60"
                >
                    Kirim ulasan
                </button>
            </form>
        @elseif (auth()->check() && ! auth()->user()->isAdmin())
            <p class="rounded-2xl bg-blue-50 px-5 py-4 text-sm text-blue-900/80 dark:bg-zinc-800 dark:text-zinc-300">
                Kamu bisa menulis ulasan setelah pesanan produk ini berstatus Selesai.
            </p>
        @endif

        @if ($this->reviews->isEmpty())
            <p class="text-sm text-slate-500">Belum ada ulasan untuk produk ini.</p>
        @else
            <ul class="divide-y divide-blue-100 dark:divide-zinc-700">
                @foreach ($this->reviews as $review)
                    <li class="space-y-2 py-5" wire:key="review-{{ $review->id }}">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-shop.stars :rating="$review->rating" />
                            <span class="text-sm font-semibold text-blue-950 dark:text-white">{{ $review->reviewerName() }}</span>
                            <span class="text-xs text-slate-500">{{ $review->created_at?->format('d/m/Y') }}</span>
                        </div>

                        @if ($review->comment)
                            <p class="whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $review->comment }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($summary['count'] > $this->reviews->count())
                <button
                    type="button"
                    wire:click="showMoreReviews"
                    class="rounded-full border border-blue-200 px-5 py-2 text-sm font-medium text-blue-800 transition hover:bg-blue-50"
                >
                    Tampilkan lebih banyak
                </button>
            @endif
        @endif
    </section>

    @if ($this->related->isNotEmpty())
        <section class="space-y-6">
            <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Produk terkait</h2>

            <div class="grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($this->related as $product)
                    <x-shop.product-card :product="$product" wire:key="related-{{ $product->id }}" />
                @endforeach
            </div>
        </section>
    @endif
</div>