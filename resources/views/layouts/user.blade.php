<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-blue-50/60 dark:bg-zinc-900">
        @php
            $mainMenu = [
                ['Dashboard', 'home', 'user.dashboard', ['user.dashboard']],
                ['Pesanan Saya', 'shopping-bag', 'orders.index', ['orders.*']],
                ['Favorit', 'heart', 'account.favorites', ['account.favorites']],
            ];

            $cartActive = request()->routeIs('account.cart');
            $chatActive = request()->routeIs('chat');

            $accountMenu = [
                ['Profil', 'user', 'account.profile', ['account.profile']],
                ['Alamat Saya', 'map-pin', 'account.addresses', ['account.addresses']],
            ];

            $linkBase = 'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition';
            $linkActive = 'bg-blue-600 text-white';
            $linkIdle = 'text-blue-100/80 hover:bg-white/10 hover:text-white';
        @endphp

        <flux:sidebar
            sticky
            collapsible="mobile"
            class="border-e border-blue-950! bg-blue-950! text-white dark:border-blue-950! dark:bg-blue-950!"
        >
            <flux:sidebar.header>
                <a href="{{ route('user.dashboard') }}" wire:navigate class="flex items-center gap-2 px-2">
                    <x-store-logo image-class="size-8 bg-white p-0.5" name-class="text-xl font-bold tracking-tight text-white" />
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-blue-300">Akun</span>
                </a>

                <flux:sidebar.collapse class="text-white lg:hidden" />
            </flux:sidebar.header>

            <nav class="mt-2 flex flex-col gap-1">
                <div class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-blue-300/70">Menu Saya</div>

                @foreach ($mainMenu as [$label, $icon, $routeName, $patterns])
                    @php($active = request()->routeIs(...$patterns))

                    <a
                        href="{{ route($routeName) }}"
                        wire:navigate
                        @class([$linkBase, $linkActive => $active, $linkIdle => ! $active])
                    >
                        <flux:icon :name="$icon" class="size-5" />
                        {{ $label }}
                    </a>
                @endforeach

                <a
                    href="{{ route('chat') }}"
                    wire:navigate
                    @class([$linkBase, $linkActive => $chatActive, $linkIdle => ! $chatActive])
                >
                    <flux:icon name="chat-bubble-left-right" class="size-5" />
                    <span class="flex items-center gap-2">
                        Chat Penjual
                        <livewire:pages::chat.unread-badge />
                    </span>
                </a>

                <a
                    href="{{ route('account.cart') }}"
                    wire:navigate
                    @class([$linkBase, $linkActive => $cartActive, $linkIdle => ! $cartActive])
                >
                    <flux:icon name="shopping-cart" class="size-5" />
                    Keranjang
                </a>

                @php($notificationsActive = request()->routeIs('account.notifications'))

                <a
                    href="{{ route('account.notifications') }}"
                    wire:navigate
                    @class([$linkBase, $linkActive => $notificationsActive, $linkIdle => ! $notificationsActive])
                >
                    <flux:icon name="bell-alert" class="size-5" />
                    <span class="flex items-center gap-2">
                        Notifikasi
                        <livewire:pages::notifications.badge audience="buyer" />
                    </span>
                </a>

                @if (auth()->user()->isSeller())
                    <div class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wider text-blue-300/70">Penjual</div>

                    <a
                        href="{{ route('seller.dashboard') }}"
                        wire:navigate
                        class="{{ $linkBase }} border border-white/20 text-white hover:bg-white/10"
                    >
                        <flux:icon name="building-storefront" class="size-5" />
                        <span class="flex flex-1 items-center justify-between">
                            Toko Saya
                            <span aria-hidden="true">&rarr;</span>
                        </span>
                    </a>
                @else
                    @php($applyActive = request()->routeIs('seller.apply'))

                    <a
                        href="{{ route('seller.apply') }}"
                        wire:navigate
                        @class([$linkBase, $linkActive => $applyActive, $linkIdle => ! $applyActive])
                    >
                        <flux:icon name="building-storefront" class="size-5" />
                        Jadi Penjual
                    </a>
                @endif

                <div class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wider text-blue-300/70">Akun</div>

                @foreach ($accountMenu as [$label, $icon, $routeName, $patterns])
                    @php($active = request()->routeIs(...$patterns))

                    <a
                        href="{{ route($routeName) }}"
                        wire:navigate
                        @class([$linkBase, $linkActive => $active, $linkIdle => ! $active])
                    >
                        <flux:icon :name="$icon" class="size-5" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <flux:spacer />

            <a
                href="{{ route('home') }}"
                class="flex items-center justify-between rounded-lg border border-white/20 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/10"
            >
                Lihat Toko
                <span aria-hidden="true">&rarr;</span>
            </a>
        </flux:sidebar>

        {{-- Top bar untuk layar kecil --}}
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Akun Saya' }}</flux:heading>
            <flux:spacer />
            <x-admin.user-dropdown />
        </flux:header>

        <flux:main>
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <div>
                    {{-- Dashboard punya judul sapaan sendiri --}}
                    @unless (request()->routeIs('user.dashboard'))
                        <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Akun Saya' }}</flux:heading>
                    @endunless
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <a
                        href="{{ route('chat') }}"
                        wire:navigate
                        aria-label="Chat Penjual"
                        class="relative flex size-10 items-center justify-center rounded-full border border-blue-100 bg-white text-blue-900 transition hover:bg-blue-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                    >
                        <flux:icon name="bell" class="size-5" />
                        <span class="absolute -end-1 -top-1">
                            <livewire:pages::chat.unread-badge />
                        </span>
                    </a>

                    <x-admin.user-dropdown />
                </div>
            </div>

            {{ $slot }}
        </flux:main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>