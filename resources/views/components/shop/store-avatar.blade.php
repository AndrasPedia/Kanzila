@props(['seller', 'size' => 'size-12 text-lg'])

<div {{ $attributes->class([$size, 'flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-800 dark:bg-zinc-700 dark:text-white']) }}>
    @if ($seller->logo_path)
        <img src="{{ $seller->logoUrl() }}" alt="Logo {{ $seller->store_name }}" class="size-full object-cover">
    @else
        <span aria-hidden="true">{{ $seller->initial() }}</span>
    @endif
</div>