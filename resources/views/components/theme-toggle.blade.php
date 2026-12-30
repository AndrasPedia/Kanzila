<button
    type="button"
    x-data
    x-on:click="$flux.dark = ! $flux.dark"
    title="Ganti tema terang/gelap"
    aria-label="Ganti tema terang/gelap"
    {{ $attributes->class('inline-flex size-10 items-center justify-center rounded-full text-blue-950 transition hover:bg-blue-50 dark:text-white dark:hover:bg-zinc-800') }}
>
    <flux:icon name="moon" class="size-5 dark:hidden" />
    <flux:icon name="sun" class="hidden size-5 dark:block" />
</button>