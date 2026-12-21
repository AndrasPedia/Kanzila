<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Tentang Kami')] class extends Component {
    //
}; ?>

@php
    $timeline = (array) config('about.timeline', []);
    $team = (array) config('about.team', []);
    $values = (array) config('about.values', []);
    $avatarStyles = [
        ['bg-blue-100', 'bg-blue-950'],
        ['bg-blue-950', 'bg-white'],
        ['bg-blue-800', 'bg-blue-50'],
        ['bg-blue-50', 'bg-blue-800'],
    ];
@endphp

<div class="space-y-16">
    {{-- Hero --}}
    <section class="space-y-8">
        <nav class="text-sm text-blue-800 dark:text-blue-400">
            <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
            <span class="text-slate-500">/ Tentang kami</span>
        </nav>

        <div class="grid items-center gap-10 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-800 dark:text-blue-400">Tentang kami</p>
                <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-blue-950 sm:text-5xl dark:text-white">
                    Cerita di balik <span class="text-blue-700 dark:text-blue-400">{{ config('app.name') }}.</span>
                </h1>
                <p class="mt-6 max-w-lg leading-relaxed text-slate-600 dark:text-zinc-400">
                    {{ config('about.intro') }}
                </p>
            </div>

            <div class="relative mx-auto aspect-[5/4] w-full max-w-lg overflow-hidden rounded-3xl rounded-tr-[8rem] bg-blue-50 dark:bg-zinc-800" aria-hidden="true">
                <div class="absolute bottom-0 start-[16%] h-[68%] w-[34%] rounded-t-full bg-blue-800"></div>
                <div class="absolute bottom-0 start-[56%] h-[42%] w-[24%] rounded-t-full bg-blue-950"></div>
            </div>
        </div>
    </section>

    {{-- Perjalanan kami --}}
    @if ($timeline !== [])
        <section class="rounded-3xl bg-blue-50 px-6 py-12 sm:px-10 dark:bg-zinc-800/60">
            <div class="grid gap-10 lg:grid-cols-3">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Perjalanan kami</h2>
                    @if (config('about.timeline_note'))
                        <p class="mt-3 text-sm text-slate-600 dark:text-zinc-400">{{ config('about.timeline_note') }}</p>
                    @endif
                </div>

                <ol class="space-y-8 lg:col-span-2">
                    @foreach ($timeline as $event)
                        <li class="grid grid-cols-[4.5rem_1fr] gap-4 sm:grid-cols-[7rem_1fr]">
                            <div class="text-xl font-semibold text-blue-800 sm:text-2xl dark:text-blue-400">{{ $event['year'] ?? '' }}</div>

                            <div class="relative border-s border-blue-200 pb-2 ps-6 dark:border-zinc-600">
                                <span class="absolute -start-[5px] top-2 size-2.5 rounded-full bg-blue-800"></span>
                                <h3 class="text-lg font-semibold text-blue-950 dark:text-white">{{ $event['title'] ?? '' }}</h3>
                                @if (! empty($event['text']))
                                    <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">{{ $event['text'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- Visi dan misi --}}
    <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-3xl bg-blue-950 p-8 text-white">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-200">Visi</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ config('about.vision') }}</p>
        </div>

        <div class="rounded-3xl bg-blue-800 p-8 text-white">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-200">Misi</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ config('about.mission') }}</p>
        </div>
    </section>

    {{-- Nilai --}}
    @if ($values !== [])
        <section class="space-y-8 rounded-3xl bg-blue-50 px-6 py-12 sm:px-10 dark:bg-zinc-800/60">
            <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Nilai yang kami pegang</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($values as $value)
                    <div class="rounded-2xl border border-blue-100 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-blue-950 dark:text-white">{{ $value['title'] ?? '' }}</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-zinc-400">{{ $value['text'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Tim --}}
    @if ($team !== [])
        <section class="space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">Orang-orang di balik {{ config('app.name') }}</h2>
                @if (config('about.team_note'))
                    <p class="text-sm text-slate-500">{{ config('about.team_note') }}</p>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-5 lg:grid-cols-4">
                @foreach ($team as $member)
                    @php([$background, $figure] = $avatarStyles[$loop->index % count($avatarStyles)])

                    <div>
                        <div class="relative aspect-square overflow-hidden rounded-2xl {{ $background }}" aria-hidden="true">
                            <div class="absolute start-1/2 top-[18%] size-[36%] -translate-x-1/2 rounded-full {{ $figure }}"></div>
                            <div class="absolute bottom-0 start-1/2 h-[38%] w-[58%] -translate-x-1/2 rounded-t-full {{ $figure }}"></div>
                        </div>

                        <p class="mt-3 font-semibold text-blue-950 dark:text-white">{{ $member['name'] ?? '' }}</p>
                        <p class="text-sm text-slate-500">{{ $member['role'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Ajakan --}}
    <section class="flex flex-col items-start justify-between gap-6 rounded-3xl bg-blue-950 px-6 py-12 text-white sm:flex-row sm:items-center sm:px-10">
        <h2 class="max-w-md text-3xl font-semibold leading-tight">Siap menemukan yang kamu cari?</h2>

        <a
            href="{{ route('products') }}"
            wire:navigate
            class="rounded-full bg-white px-7 py-3 text-sm font-semibold text-blue-950 transition hover:bg-blue-50"
        >
            Lihat semua produk &rarr;
        </a>
    </section>
</div>