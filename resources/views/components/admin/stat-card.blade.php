@props(['label', 'value', 'icon' => null, 'tone' => 'default', 'change' => null, 'changeTone' => 'flat'])

@php
    $iconClasses = match ($tone) {
        'warning' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
        'success' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
        'violet' => 'bg-violet-100 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400',
        'rose' => 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400',
        default => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
    };

    $changeClasses = match ($changeTone) {
        'up' => 'text-emerald-600 dark:text-emerald-400',
        'down' => 'text-rose-600 dark:text-rose-400',
        default => 'text-blue-900/50 dark:text-zinc-400',
    };
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col justify-center rounded-xl border border-blue-100 bg-white px-3 py-3 sm:px-4 dark:border-zinc-700 dark:bg-zinc-900') }}>
    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1">
        <div class="col-start-1 row-start-1 truncate text-xs text-blue-900/70 dark:text-zinc-400">{{ $label }}</div>

        @if ($icon)
            <div class="col-start-2 row-start-1 flex size-8 shrink-0 items-center justify-center rounded-lg sm:row-span-3 sm:size-11 sm:rounded-xl {{ $iconClasses }}">
                <flux:icon :name="$icon" class="size-4 sm:size-6" />
            </div>
        @endif

        <div class="col-span-2 col-start-1 row-start-2 truncate text-lg font-semibold tracking-tight text-blue-950 sm:col-span-1 sm:text-xl dark:text-white">{{ $value }}</div>

        @if ($change)
            <div class="col-span-2 col-start-1 row-start-3 text-[11px] leading-tight sm:col-span-1 {{ $changeClasses }}">{{ $change }}</div>
        @endif
    </div>
</div>