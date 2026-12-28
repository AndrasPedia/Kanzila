@props(['title' => null, 'description' => null, 'flush' => false])

<div {{ $attributes->class('rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-900') }}>
    @if ($title)
        <div @class([
            'flex flex-wrap items-start justify-between gap-3 px-5 pt-5 sm:flex-nowrap',
            'border-b border-blue-100 pb-4 dark:border-zinc-700' => $flush,
            'pb-1' => ! $flush,
        ])>
            <div class="min-w-0">
                <h2 class="text-lg font-semibold text-blue-950 dark:text-white">{{ $title }}</h2>

                @if ($description)
                    <p class="mt-1 text-sm text-blue-900/70 dark:text-zinc-400">{{ $description }}</p>
                @endif
            </div>

            @isset($action)
                <div class="shrink-0">{{ $action }}</div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => ! $flush])>
        {{ $slot }}
    </div>
</div>