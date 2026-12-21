<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-white text-slate-700 antialiased dark:bg-zinc-900 dark:text-zinc-300">
        @php
            $isSuccess = request()->routeIs('checkout.success');

            $steps = [
                ['Keranjang', 'done'],
                ['Pengiriman & pembayaran', $isSuccess ? 'done' : 'current'],
                ['Selesai', $isSuccess ? 'done' : 'todo'],
            ];
        @endphp

        <header class="border-b border-blue-50 dark:border-zinc-800">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
                <a href="{{ route('home') }}" wire:navigate>
                    <x-store-logo image-class="size-9" name-class="text-2xl font-bold tracking-tight text-blue-700" />
                </a>

                <ol class="hidden items-center gap-3 text-sm md:flex">
                    @foreach ($steps as $index => [$label, $state])
                        <li class="flex items-center gap-2">
                            <span @class([
                                'flex size-7 items-center justify-center rounded-full text-xs font-semibold',
                                'bg-blue-700 text-white' => $state === 'done',
                                'bg-blue-950 text-white' => $state === 'current',
                                'border border-blue-200 text-blue-400' => $state === 'todo',
                            ])>
                                @if ($state === 'done')
                                    <flux:icon name="check" class="size-4" />
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span @class([
                                'font-medium text-blue-950 dark:text-white' => $state !== 'todo',
                                'text-blue-900/50 dark:text-zinc-500' => $state === 'todo',
                            ])>{{ $label }}</span>
                        </li>

                        @if (! $loop->last)
                            <li aria-hidden="true" class="h-0.5 w-8 {{ $state === 'done' ? 'bg-blue-700' : 'bg-blue-100' }}"></li>
                        @endif
                    @endforeach
                </ol>

                @if ($isSuccess)
                    <a href="{{ route('home') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Ke beranda →</a>
                @else
                    <a href="{{ route('cart') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">← Kembali ke keranjang</a>
                @endif
            </div>

            <div class="px-4 pb-3 text-center text-xs font-medium text-blue-900/60 md:hidden">
                Langkah {{ $isSuccess ? 3 : 2 }} dari 3
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-10 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="border-t border-blue-50 dark:border-zinc-800">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-6 text-sm text-blue-900/60 sm:px-6">
                <span>© {{ date('Y') }} {{ config('app.name') }}. Seluruh hak dilindungi.</span>

                <div class="flex gap-4">
                    <a href="{{ route('about') }}" wire:navigate class="hover:text-blue-700">Tentang kami</a>
                    <a href="{{ route('faq') }}" wire:navigate class="hover:text-blue-700">FAQ</a>
                </div>
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>