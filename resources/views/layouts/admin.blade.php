<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-blue-50/60 dark:bg-zinc-900">
        @php
            $menu = [
                ['Dashboard', 'home', 'admin.dashboard', ['admin.dashboard']],
                ['Kategori', 'tag', 'admin.categories', ['admin.categories']],
                ['Produk', 'cube', 'admin.products.index', ['admin.products.*']],
                ['Pesanan', 'shopping-bag', 'admin.orders.index', ['admin.orders.*']],
                ['Voucher', 'ticket', 'admin.vouchers', ['admin.vouchers']],
                ['Pengguna', 'users', 'admin.users.index', ['admin.users.*']],
                ['Penjual', 'building-storefront', 'admin.sellers', ['admin.sellers']],
                ['Artikel', 'newspaper', 'admin.articles.index', ['admin.articles.*']],
                ['FAQ', 'question-mark-circle', 'admin.faqs', ['admin.faqs']],
                ['Langganan Email', 'envelope', 'admin.subscribers', ['admin.subscribers']],
                ['Pengaturan Toko', 'cog-6-tooth', 'admin.store', ['admin.store']],
            ];
            $chatActive = request()->routeIs('admin.chat');
        @endphp

        <flux:sidebar
            sticky
            collapsible="mobile"
            class="border-e border-blue-950! bg-blue-950! text-white dark:border-blue-950! dark:bg-blue-950!"
        >
            <flux:sidebar.header>
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center gap-2 px-2">
                    <x-store-logo image-class="size-8 bg-white p-0.5" name-class="text-xl font-bold tracking-tight text-white" />
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-blue-300">Admin</span>
                </a>

                <flux:sidebar.collapse class="text-white lg:hidden" />
            </flux:sidebar.header>

            <nav class="mt-2 flex flex-col gap-1">
                @foreach ($menu as [$label, $icon, $routeName, $patterns])
                    @php($active = request()->routeIs(...$patterns))

                    <a
                        href="{{ route($routeName) }}"
                        wire:navigate
                        @class([
                            'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                            'bg-blue-600 text-white' => $active,
                            'text-blue-100/80 hover:bg-white/10 hover:text-white' => ! $active,
                        ])
                    >
                        <flux:icon :name="$icon" class="size-5" />
                        {{ $label }}
                    </a>
                @endforeach

                <a
                    href="{{ route('admin.chat') }}"
                    wire:navigate
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                        'bg-blue-600 text-white' => $chatActive,
                        'text-blue-100/80 hover:bg-white/10 hover:text-white' => ! $chatActive,
                    ])
                >
                    <flux:icon name="chat-bubble-left-right" class="size-5" />
                    <span class="flex items-center gap-2">
                        Pesan
                        <livewire:pages::chat.unread-badge />
                    </span>
                </a>
            </nav>

            <flux:spacer />

            <a
                href="{{ route('home') }}"
                class="flex items-center justify-between rounded-lg border border-white/20 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/10"
            >
                Lihat toko
                <span aria-hidden="true">&rarr;</span>
            </a>
        </flux:sidebar>

        {{-- Top bar untuk layar kecil --}}
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Admin' }}</flux:heading>
            <flux:spacer />
            <x-admin.user-dropdown />
        </flux:header>

        <flux:main>
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <div>
                    {{-- Dashboard punya judul sapaan sendiri --}}
                    @unless (request()->routeIs('admin.dashboard'))
                        <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Admin' }}</flux:heading>
                    @endunless
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <a
                        href="{{ route('admin.chat') }}"
                        wire:navigate
                        aria-label="Pesan"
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