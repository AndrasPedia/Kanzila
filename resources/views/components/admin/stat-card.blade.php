@props(['label', 'value', 'icon' => null, 'tone' => 'default', 'change' => null, 'changeTone' => 'flat'])

@php
    $iconClasses = match ($tone) {
        'warning' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
        default => 'bg-blue-50 text-blue-700 dark:bg-zinc-700 dark:text-zinc-300',
    };

    $changeClasses = match ($changeTone) {
        'up' => 'text-emerald-600 dark:text-emerald-400',
        'down' => 'text-rose-600 dark:text-rose-400',
        default => 'text-blue-900/50 dark:text-zinc-400',
    };
@endphp

<div {{ $attributes->class('rounded-2xl border border-blue-100 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900') }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">{{ $label }}</div>
            <div class="mt-2 truncate text-2xl font-bold tracking-tight text-blue-950 sm:text-3xl dark:text-white">{{ $value }}</div>
        </div>

        @if ($icon)
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconClasses }}">
                <flux:icon :name="$icon" class="size-5" />
            </div>
        @endif
    </div>

    @if ($change)
        <div class="mt-2 text-xs {{ $changeClasses }}">{{ $change }}</div>
    @endif
</div>