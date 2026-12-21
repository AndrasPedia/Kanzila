@props(['article'])

@php
    // Pola sampul dipilih berdasarkan id kategori, jadi kategori baru langsung punya tampilan.
    $variant = max(0, ((int) $article->article_category_id) - 1) % 4;

    $background = match ($variant) {
        0 => 'bg-blue-100 dark:bg-zinc-700',
        1 => 'bg-blue-950',
        2 => 'bg-blue-800',
        default => 'bg-blue-50 dark:bg-zinc-800',
    };
@endphp

<div {{ $attributes->class(['relative overflow-hidden', $background]) }}>
    @if ($article->image_path)
        <img
            src="{{ $article->imageUrl() }}"
            alt="{{ $article->title }}"
            loading="lazy"
            class="absolute inset-0 size-full object-cover"
        >
    @else
        <div class="absolute inset-0" aria-hidden="true">
            @if ($variant === 0)
                <div class="absolute bottom-0 start-[14%] h-[62%] w-[30%] rounded-t-full bg-blue-800"></div>
                <div class="absolute end-[16%] top-[16%] size-[18%] rounded-full bg-white"></div>
            @elseif ($variant === 1)
                <div class="absolute inset-x-[20%] inset-y-[26%] rounded-xl bg-white"></div>
            @elseif ($variant === 2)
                <div class="absolute start-1/2 top-1/2 size-[48%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-blue-50"></div>
            @else
                <div class="absolute start-1/2 top-[16%] size-[24%] -translate-x-1/2 rounded-full bg-blue-800"></div>
                <div class="absolute bottom-0 start-1/2 h-[40%] w-[52%] -translate-x-1/2 rounded-t-full bg-blue-950"></div>
            @endif
        </div>
    @endif
</div>