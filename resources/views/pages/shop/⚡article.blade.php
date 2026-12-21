<?php

use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Artikel')] class extends Component {
    #[Locked]
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;

        // 404 bila belum terbit, masih terjadwal, atau tidak ditemukan.
        Article::query()->published()->where('slug', $slug)->firstOrFail();
    }

    #[Computed]
    public function article(): Article
    {
        return Article::query()->published()->where('slug', $this->slug)->firstOrFail();
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function related(): Collection
    {
        return Article::query()
            ->published()
            ->where('article_category_id', $this->article->article_category_id)
            ->whereKeyNot($this->article->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }
}; ?>

<article class="space-y-12">
    <div class="mx-auto w-full max-w-3xl space-y-8">
        <nav class="text-sm text-blue-800 dark:text-blue-400">
            <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
            <span class="text-slate-500">/</span>
            <a href="{{ route('blog') }}" wire:navigate class="hover:underline">Blog</a>
            <span class="text-slate-500">/ {{ $this->article->category->label() }}</span>
        </nav>

        <header class="space-y-4">
            <p class="text-[11px] font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">
                {{ $this->article->category->label() }}
            </p>

            <h1 class="text-4xl font-bold leading-tight tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                {{ $this->article->title }}
            </h1>

            <p class="text-lg text-slate-600 dark:text-zinc-400">{{ $this->article->excerpt }}</p>

            <p class="text-sm text-slate-500">
                {{ $this->article->published_at?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $this->article->readingMinutes() }} menit baca
            </p>
        </header>
    </div>

    <x-shop.article-cover :article="$this->article" class="mx-auto aspect-[16/8] w-full max-w-5xl rounded-3xl" />

    <div class="mx-auto w-full max-w-3xl space-y-4 text-lg leading-relaxed text-slate-700 dark:text-zinc-300">
        @foreach ($this->article->blocks() as $block)
            @if ($block['type'] === 'heading')
                <h2 class="pt-4 text-2xl font-bold text-blue-950 dark:text-white">{{ $block['text'] }}</h2>
            @elseif ($block['type'] === 'list')
                <ul class="list-disc space-y-1 ps-6 marker:text-blue-800">
                    @foreach ($block['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @else
                <p class="whitespace-pre-line">{{ $block['text'] }}</p>
            @endif
        @endforeach
    </div>

    <div class="mx-auto w-full max-w-3xl border-t border-slate-200 pt-6 dark:border-zinc-700">
        <a href="{{ route('blog') }}" wire:navigate class="text-sm font-semibold text-blue-800 hover:underline dark:text-blue-400">
            &larr; Kembali ke blog
        </a>
    </div>

    @if ($this->related->isNotEmpty())
        <section class="space-y-6">
            <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Artikel lainnya</h2>

            <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->related as $item)
                    <a
                        href="{{ route('blog.show', $item->slug) }}"
                        wire:navigate
                        wire:key="related-{{ $item->id }}"
                        class="group flex flex-col"
                    >
                        <x-shop.article-cover :article="$item" class="aspect-[16/10] rounded-2xl" />

                        <p class="mt-4 text-[11px] font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">
                            {{ $item->category->label() }}
                        </p>
                        <h3 class="mt-1 text-xl font-bold leading-snug text-blue-950 group-hover:text-blue-800 dark:text-white dark:group-hover:text-blue-400">
                            {{ $item->title }}
                        </h3>
                        <p class="mt-3 text-xs text-slate-500">
                            {{ $item->published_at?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $item->readingMinutes() }} menit baca
                        </p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</article>