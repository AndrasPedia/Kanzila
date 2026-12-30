<?php

use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Beranda')] class extends Component {
    public function mount(): void
    {
        // Link lama (/?search=... atau /?category=...) dialihkan ke halaman produk.
        $filters = array_filter(
            request()->only(['search', 'category']),
            fn ($value) => is_string($value) && $value !== '',
        );

        if ($filters !== []) {
            $this->redirectRoute('products', $filters, navigate: true);
        }
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->orderBy('name')
            ->limit(6)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function featured(): Collection
    {
        return Product::query()
            ->active()
            ->featured()
            ->with('category')
            ->latest('id')
            ->limit(4)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function latest(): Collection
    {
        return Product::query()
            ->active()
            ->with('category')
            ->latest('id')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, Faq>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return Faq::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(6)
            ->get();
    }
}; ?>

<div class="space-y-16">
    {{-- Hero --}}
    <section class="grid items-center gap-10 py-4 lg:grid-cols-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">Toko serba ada, tertata rapi</p>
            <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                Semua yang kamu cari, <span class="text-blue-700 dark:text-blue-400">satu tempat.</span>
            </h1>
            <p class="mt-5 max-w-md text-slate-600 dark:text-zinc-400">
                Dari kebutuhan rumah sampai gaya sehari-hari. Pilih produk yang kamu suka, stok selalu diperbarui.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a
                    href="{{ route('products') }}"
                    wire:navigate
                    class="rounded-full bg-blue-800 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-900"
                >
                    Mulai belanja
                </a>
                <a
                    href="#unggulan"
                    class="rounded-full border border-slate-300 px-6 py-3 text-sm font-semibold text-blue-950 transition hover:bg-slate-50 dark:border-zinc-600 dark:text-white dark:hover:bg-zinc-800"
                >
                    Lihat pilihan minggu ini
                </a>
            </div>
        </div>

        @php
            $heroImageUrl = \App\Support\StoreSettings::heroImageUrl();
        @endphp

        @if ($heroImageUrl)
            <div class="relative mx-auto aspect-[5/4] w-full max-w-lg overflow-hidden rounded-t-[8rem] rounded-b-3xl bg-blue-50 dark:bg-zinc-800">
                <img src="{{ $heroImageUrl }}" alt="{{ config('app.name') }}" class="absolute inset-0 size-full object-cover">
            </div>
        @else
            <div class="relative mx-auto aspect-[5/4] w-full max-w-lg overflow-hidden rounded-t-[8rem] rounded-b-3xl bg-blue-50 dark:bg-zinc-800" aria-hidden="true">
                <div class="absolute end-10 top-10 size-10 rounded-full bg-white dark:bg-zinc-700"></div>
                <div class="absolute bottom-0 start-[18%] h-[62%] w-[38%] rounded-t-full bg-blue-800"></div>
                <div class="absolute bottom-0 start-[52%] h-[42%] w-[28%] rounded-t-full bg-blue-950"></div>
            </div>
        @endif
    </section>

    {{-- Kategori --}}
    @if ($this->categories->isNotEmpty())
        <section id="kategori" class="scroll-mt-24 rounded-3xl bg-blue-50 px-6 py-12 sm:px-10 dark:bg-zinc-800/60">
            <div class="grid gap-8 lg:grid-cols-3">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Jelajahi menurut kategori</h2>
                    <p class="mt-3 text-sm text-slate-600 dark:text-zinc-400">Rak utama kami, semuanya satu klik dari beranda.</p>
                </div>

                <div class="lg:col-span-2">
                    @foreach ($this->categories as $item)
                        <a
                            href="{{ route('products', ['category' => $item->slug]) }}"
                            wire:navigate
                            wire:key="category-{{ $item->id }}"
                            class="flex items-center gap-4 border-t border-blue-100 py-4 text-blue-950 transition last:border-b hover:text-blue-800 dark:border-zinc-700 dark:text-white dark:hover:text-blue-400"
                        >
                            <span class="w-6 text-xs text-slate-400">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="flex-1 text-xl font-semibold">{{ $item->name }}</span>
                            <span class="text-xs text-slate-500">Lihat semua &rarr;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Produk unggulan --}}
    @if ($this->featured->isNotEmpty())
        @php
            $main = $this->featured->first();
            $others = $this->featured->slice(1);
        @endphp

        <section id="unggulan" class="scroll-mt-24 space-y-6">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Produk unggulan</h2>
                <p class="hidden text-sm text-slate-500 sm:block">Dipilih tim {{ config('app.name') }} untuk kamu.</p>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <a
                    href="{{ route('shop.product', $main->slug) }}"
                    wire:navigate
                    class="group relative flex min-h-96 flex-col justify-end overflow-hidden rounded-3xl bg-blue-950 p-8 text-white lg:min-h-[28rem]"
                >
                    @if ($main->image_path)
                        {{-- Foto memenuhi seluruh kartu, gradasi navy menjaga teks tetap terbaca --}}
                        <img
                            src="{{ $main->imageUrl() }}"
                            alt="{{ $main->name }}"
                            class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-blue-950 via-blue-950/50 to-transparent" aria-hidden="true"></div>
                    @else
                        <div class="absolute end-8 top-8 flex size-48 items-center justify-center rounded-full bg-blue-800 sm:size-56" aria-hidden="true">
                            <div class="h-24 w-16 rounded-xl bg-white"></div>
                        </div>
                    @endif

                    <div class="relative space-y-3">
                        <span class="inline-block rounded-full bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-widest text-blue-950">Unggulan</span>
                        <h3 class="text-3xl font-bold leading-tight">{{ $main->name }}</h3>
                        <p class="text-blue-100"><x-shop.price :product="$main" /></p>
                        <span class="inline-block rounded-full bg-white px-6 py-3 text-sm font-semibold text-blue-950 transition group-hover:bg-blue-50">
                            Lihat produk
                        </span>
                    </div>
                </a>

                @if ($others->isNotEmpty())
                    <div class="grid gap-5">
                        @foreach ($others as $product)
                            <a
                                href="{{ route('shop.product', $product->slug) }}"
                                wire:navigate
                                wire:key="featured-{{ $product->id }}"
                                class="flex items-center gap-5 rounded-3xl bg-blue-50 p-5 transition hover:bg-blue-100 dark:bg-zinc-800 dark:hover:bg-zinc-700"
                            >
                                <div class="flex size-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-blue-100 dark:bg-zinc-700">
                                    @if ($product->image_path)
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                                    @else
                                        <flux:icon name="photo" class="size-8 text-blue-300" />
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500">{{ $product->category->name }}</p>
                                    <h3 class="line-clamp-2 text-lg font-semibold text-blue-950 dark:text-white">{{ $product->name }}</h3>
                                    <p class="mt-1 font-semibold text-blue-800 dark:text-blue-400"><x-shop.price :product="$product" /></p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Semua produk --}}
    <section id="produk" class="scroll-mt-24 space-y-6">
        <div class="flex items-end justify-between gap-4">
            <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Semua produk</h2>
            <a href="{{ route('products') }}" wire:navigate class="text-sm font-semibold text-blue-800 hover:underline dark:text-blue-400">Lihat semua &rarr;</a>
        </div>

        @if ($this->latest->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
                <flux:icon name="photo" class="mx-auto size-10 text-slate-400" />
                <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada produk</p>
                <p class="mt-1 text-sm text-slate-500">Produk baru akan segera hadir.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-5 lg:grid-cols-4">
                @foreach ($this->latest as $product)
                    <x-shop.product-card :product="$product" wire:key="latest-{{ $product->id }}" />
                @endforeach
            </div>

            <div class="pt-4 text-center">
                <a
                    href="{{ route('products') }}"
                    wire:navigate
                    class="inline-block rounded-full bg-blue-800 px-8 py-3 text-sm font-semibold text-white transition hover:bg-blue-900"
                >
                    Lihat semua produk &rarr;
                </a>
            </div>
        @endif
    </section>

    {{-- Tentang kami --}}
    <section id="tentang" class="scroll-mt-24 grid items-center gap-10 rounded-3xl bg-blue-50 p-6 sm:p-10 lg:grid-cols-2 dark:bg-zinc-800/60">
        <div class="relative mx-auto aspect-[5/4] w-full max-w-md overflow-hidden rounded-3xl rounded-tr-[6rem] bg-blue-100 dark:bg-zinc-700" aria-hidden="true">
            <div class="absolute bottom-0 start-[14%] h-[70%] w-[34%] rounded-t-full bg-blue-800"></div>
            <div class="absolute bottom-0 start-[52%] h-[44%] w-[26%] rounded-t-full bg-blue-950"></div>
        </div>

        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">Tentang kami</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Belanja yang terasa tenang.</h2>
            <p class="mt-4 text-slate-600 dark:text-zinc-400">{{ config('about.intro') }}</p>

            <a href="{{ route('about') }}" wire:navigate class="mt-4 inline-block text-sm font-semibold text-blue-800 hover:underline dark:text-blue-400">
                Baca cerita kami &rarr;
            </a>

            <div class="mt-6 grid gap-5 sm:grid-cols-3">
                @foreach (collect((array) config('about.values', []))->take(3) as $value)
                    <div>
                        <h3 class="text-sm font-semibold text-blue-950 dark:text-white">{{ $value['title'] ?? '' }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $value['text'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Keunggulan --}}
    <section class="grid gap-8 rounded-3xl bg-blue-950 px-6 py-10 text-white sm:grid-cols-3 sm:px-10">
        <div>
            <h3 class="text-lg font-semibold">Pengiriman cepat</h3>
            <p class="mt-2 text-sm text-blue-100/80">Pesanan dikemas rapi dan dikirim ke seluruh Indonesia.</p>
        </div>
        <div>
            <h3 class="text-lg font-semibold">Stok selalu akurat</h3>
            <p class="mt-2 text-sm text-blue-100/80">Stok dicek saat checkout, jadi pesananmu pasti tersedia.</p>
        </div>
        <div>
            <h3 class="text-lg font-semibold">Pesanan mudah dilacak</h3>
            <p class="mt-2 text-sm text-blue-100/80">Pantau status pesanan dari dashboard akunmu.</p>
        </div>
    </section>

    {{-- FAQ (dari database; disembunyikan bila belum ada FAQ yang tampil) --}}
    @if ($this->faqs->isNotEmpty())
        <section id="faq" class="scroll-mt-24 grid gap-8 lg:grid-cols-3">
            <div>
                <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Pertanyaan yang sering diajukan</h2>
                <p class="mt-3 text-sm text-slate-600 dark:text-zinc-400">Tidak menemukan jawabannya? Tanya penjual lewat chat.</p>
                <a href="{{ route('faq') }}" wire:navigate class="mt-4 inline-block text-sm font-semibold text-blue-800 hover:underline dark:text-blue-400">
                    Lihat semua pertanyaan &rarr;
                </a>
            </div>

            <div class="lg:col-span-2">
                @foreach ($this->faqs as $faq)
                    <details wire:key="home-faq-{{ $faq->id }}" class="group border-t border-slate-200 py-4 last:border-b dark:border-zinc-700">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-blue-950 dark:text-white [&::-webkit-details-marker]:hidden">
                            {{ $faq->question }}
                            <flux:icon name="chevron-down" class="size-4 shrink-0 transition group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
</div>