@props(['rating' => 0, 'size' => 'size-4'])

@php($filled = (int) round((float) $rating))

<span
    {{ $attributes->class('inline-flex items-center gap-0.5') }}
    role="img"
    aria-label="Rating {{ number_format((float) $rating, 1, ',', '.') }} dari 5"
>
    @foreach (range(1, 5) as $i)
        <flux:icon
            name="star"
            variant="solid"
            class="{{ $size }} {{ $i <= $filled ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}"
        />
    @endforeach
</span>