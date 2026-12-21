<?php

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Blog')] class extends Component {
    private const PAGE_SIZE = 6;

    private const MAX_ITEMS = 60;

    #[Url]
    public string $category = '';

    #[Locked]
    public int $perPage = self::PAGE_SIZE;

    public function selectCategory(string $value): void
    {
        $this->category = $value;
        $this->perPage = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + self::PAGE_SIZE, self::MAX_ITEMS);
    }

    /**
     * Kategori yang dipilih, atau null bila kosong atau tidak dikenal.
     */
    #[Computed]
    public function activeCategory(): ?ArticleCategory
    {
        if ($this->category === '') {
            return null;
        }

        return ArticleCategory::query()->where('slug', $this->category)->first();
    }

    /**
     * Kategori yang punya minimal satu artikel terbit, untuk chip penyaring.
     *
     * @return Collection<int, ArticleCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ArticleCategory::query()
            ->whereHas('articles', fn (Builder $query) => $query->published())
            ->orderBy('id')
            ->get();
    }

    /**
     * Artikel utama hanya tampil saat tidak ada kategori yang dipilih.
     */
    #[Computed]
    public function featured(): ?Article
    {
        if ($this->activeCategory !== null) {
            return null;
        }

        return Article::query()
            ->published()
            ->where('is_featured', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Builder<Article>
     */
    protected function listQuery(): Builder
    {
        $category = $this->activeCategory;
        $featured = $this->featured;

        return Article::query()
            ->published()
            ->when($category !== null, fn (Builder $query) => $query->where('article_category_id', $category?->id))
            ->when($featured !== null, fn (Builder $query) => $query->whereKeyNot($featured?->id));
    }

    #[Computed]
    public function total(): int
    {
        return $this->listQuery()->count();
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function articles(): Collection
    {
        return $this->listQuery()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(min($this->perPage, self::MAX_ITEMS))
            ->get();
    }

    #[Computed]
    public function hasMore(): bool
    {
        return $this->articles->count() < $this->total
            && $this->perPage < self::MAX_ITEMS;
    }
}; ?>

<div class="space-y-12">
    <div class="space-y-6">
        <nav class="text-sm text-blue-800 dark:text-blue-400">
            <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
            <span class="text-slate-500">/ Blog</span>
        </nav>

        <div>
            <h1 class="text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                Blog <span class="text-blue-700 dark:text-blue-400">{{ config('app.name') }}.</span>
            </h1>
            <p class="mt-3 text-slate-600 dark:text-zinc-400">Tips belanja, inspirasi, dan kabar terbaru dari {{ config('app.name') }}.</p>
        </div>

        {{-- Chip kategori --}}
        <div class="flex flex-wrap gap-3">
            <button
                type="button"
                wire:click="selectCategory('')"
                @class([
                    'rounded-full border px-5 py-2 text-sm font-medium transition',
                    'border-blue-800 bg-blue-800 text-white' => $this->activeCategory === null,
                    'border-slate-300 bg-white text-blue-950 hover:border-blue-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200' => $this->activeCategory !== null,
                ])
            >
                Semua
            </button>

            @foreach ($this->categories as $option)
                <button
                    type="button"
                    wire:key="chip-{{ $option->id }}"
                    wire:click="selectCategory('{{ $option->slug }}')"
                    @class([
                        'rounded-full border px-5 py-2 text-sm font-medium transition',
                        'border-blue-800 bg-blue-800 text-white' => $category === $option->slug,
                        'border-slate-300 bg-white text-blue-950 hover:border-blue-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200' => $category !== $option->slug,
                    ])
                >
                    {{ $option->label() }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Artikel utama --}}
    @if ($this->featured)
        @php($featured = $this->featured)

        <a
            href="{{ route('blog.show', $featured->slug) }}"
            wire:navigate
            class="group grid overflow-hidden rounded-3xl bg-blue-50 md:grid-cols-2 dark:bg-zinc-800/60"
        >
            <x-shop.article-cover :article="$featured" class="aspect-[16/10] md:aspect-auto md:min-h-80" />

            <div class="flex flex-col items-start justify-center gap-4 p-8 sm:p-10">
                <span class="rounded-full bg-blue-800 px-3 py-1 text-[11px] font-semibold uppercase tracking-widest text-white">Artikel utama</span>

                <h2 class="text-3xl font-bold leading-tight tracking-tight text-blue-950 dark:text-white">{{ $featured->title }}</h2>

                <p class="text-slate-600 dark:text-zinc-400">{{ $featured->excerpt }}</p>

                <p class="text-sm text-slate-500">
                    {{ $featured->published_at?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $featured->readingMinutes() }} menit baca
                </p>

                <span class="rounded-full bg-blue-800 px-6 py-3 text-sm font-semibold text-white transition group-hover:bg-blue-900">
                    Baca artikel &rarr;
                </span>
            </div>
        </a>
    @endif

    {{-- Artikel terbaru --}}
    <section class="space-y-6">
        <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">
            @if ($this->featured === null && $this->activeCategory)
                {{ $this->activeCategory->label() }}
            @else
                Artikel terbaru
            @endif
        </h2>

        @if ($this->articles->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
                <flux:icon name="newspaper" class="mx-auto size-10 text-slate-400" />
                <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada artikel</p>
                <p class="mt-1 text-sm text-slate-500">Artikel baru akan segera hadir.</p>
            </div>
        @else
            <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->articles as $article)
                    <a
                        href="{{ route('blog.show', $article->slug) }}"
                        wire:navigate
                        wire:key="article-{{ $article->id }}"
                        class="group flex flex-col"
                    >
                        <x-shop.article-cover :article="$article" class="aspect-[16/10] rounded-2xl" />

                        <p class="mt-4 text-[11px] font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">
                            {{ $article->category->label() }}
                        </p>

                        <h3 class="mt-1 text-xl font-bold leading-snug text-blue-950 group-hover:text-blue-800 dark:text-white dark:group-hover:text-blue-400">
                            {{ $article->title }}
                        </h3>

                        <p class="mt-2 line-clamp-3 text-sm text-slate-600 dark:text-zinc-400">{{ $article->excerpt }}</p>

                        <p class="mt-3 text-xs text-slate-500">
                            {{ $article->published_at?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $article->readingMinutes() }} menit baca
                        </p>
                    </a>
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
                        Muat artikel lainnya
                    </button>
                </div>
            @endif
        @endif
    </section>

    <livewire:pages::shop.newsletter-form />
</div>