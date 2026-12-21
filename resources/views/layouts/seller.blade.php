<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-blue-50/60 dark:bg-zinc-900">
        @php
            $profile = auth()->user()->sellerProfile;

            // Pesanan yang menunggu dikonfirmasi penjual.
            $waitingOrders = $profile
                ? \App\Models\Order::query()
                    ->where('seller_profile_id', $profile->id)
                    ->where('status', \App\Enums\OrderStatus::Pending->value)
                    ->count()
                : 0;

            $menu = [
                ['Dashboard', 'home', 'seller.dashboard', ['seller.dashboard']],
                ['Produk', 'cube', 'seller.products.index', ['seller.products.*']],
                ['Pesanan Masuk', 'truck', 'seller.orders.index', ['seller.orders.*']],
                ['Pesan', 'chat-bubble-left-right', 'seller.chat', ['seller.chat']],
                ['Notifikasi', 'bell-alert', 'seller.notifications', ['seller.notifications']],
                ['Pengaturan Toko', 'cog-6-tooth', 'seller.settings', ['seller.settings']],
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
                <a href="{{ route('seller.dashboard') }}" wire:navigate class="flex items-center gap-2 px-2">
                    <x-store-logo image-class="size-8 bg-white p-0.5" name-class="text-xl font-bold tracking-tight text-white" />
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-blue-300">Penjual</span>
                </a>

                <flux:sidebar.collapse class="text-white lg:hidden" />
            </flux:sidebar.header>

            @if ($profile)
                <div class="mx-1 flex items-center gap-3 rounded-lg bg-white/10 px-3 py-2">
                    <x-shop.store-avatar :seller="$profile" size="size-9 text-sm" />
                    <div class="min-w-0">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-blue-300/80">Toko</div>
                        <div class="truncate text-sm font-semibold text-white">{{ $profile->store_name }}</div>
                    </div>
                </div>
            @endif

            <nav class="mt-2 flex flex-col gap-1">
                <div class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-blue-300/70">Kelola Toko</div>

                @foreach ($menu as [$label, $icon, $routeName, $patterns])
                    @php($active = request()->routeIs(...$patterns))

                    <a
                        href="{{ route($routeName) }}"
                        wire:navigate
                        @class([$linkBase, $linkActive => $active, $linkIdle => ! $active])
                    >
                        <flux:icon :name="$icon" class="size-5" />
                        <span class="flex flex-1 items-center justify-between gap-2">
                            {{ $label }}

                            @if ($routeName === 'seller.orders.index' && $waitingOrders > 0)
                                <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-blue-950">{{ $waitingOrders }}</span>
                            @endif

                            @if ($routeName === 'seller.chat')
                                <livewire:pages::chat.seller-badge />
                            @endif

                            @if ($routeName === 'seller.notifications')
                                <livewire:pages::notifications.badge audience="seller" />
                            @endif
                        </span>
                    </a>
                @endforeach
            </nav>

            <flux:spacer />

            <div class="space-y-2">
                <a
                    href="{{ route('user.dashboard') }}"
                    wire:navigate
                    class="flex items-center justify-between rounded-lg border border-white/20 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/10"
                >
                    Akun Pembeli
                    <span aria-hidden="true">&rarr;</span>
                </a>

                <a
                    href="{{ route('home') }}"
                    class="flex items-center justify-between rounded-lg border border-white/20 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/10"
                >
                    Lihat Toko
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </flux:sidebar>

        {{-- Top bar untuk layar kecil --}}
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Toko Saya' }}</flux:heading>
            <flux:spacer />
            <x-admin.user-dropdown />
        </flux:header>

        <flux:main>
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Toko Saya' }}</flux:heading>

                <div class="ml-auto">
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