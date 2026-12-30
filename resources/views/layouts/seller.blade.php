<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')

        <style>
            /* Grid tanpa jumlah kolom dasar punya kolom otomatis yang bisa melebar melewati layar. */
            @layer base {
                .seller-main .grid {
                    grid-template-columns: minmax(0, 1fr);
                }
            }

            /* Header HP: kotak biru, teks putih. */
            .seller-topbar,
            .seller-topbar [data-flux-heading],
            .seller-topbar button,
            .seller-topbar svg {
                color: #fff !important;
            }

            .seller-topbar [data-flux-avatar],
            .seller-topbar [data-flux-avatar] * {
                color: #18181b !important;
            }

            .seller-topbar [data-flux-avatar] {
                background-color: #fff !important;
            }

            .seller-topbar [data-flux-menu],
            .seller-topbar [data-flux-menu] * {
                color: #27272a !important;
            }

            .dark .seller-topbar [data-flux-menu],
            .dark .seller-topbar [data-flux-menu] * {
                color: #fafafa !important;
            }

            /* Tabel menjadi kartu ringkas di layar kecil. */
            @media (max-width: 1023.98px) {
                .seller-main table {
                    display: block;
                    width: 100%;
                }

                .seller-main table thead {
                    display: none;
                }

                .seller-main table tbody {
                    display: block;
                }

                .seller-main table tbody tr {
                    display: block;
                    width: calc(100% - 1.5rem) !important;
                    box-sizing: border-box !important;
                    margin: 0.5rem 0.75rem;
                    padding: 0.25rem 0.75rem;
                    border: 1px solid rgb(219 234 254);
                    border-radius: 0.75rem;
                    background: #fff;
                }

                .dark .seller-main table tbody tr {
                    border-color: rgb(63 63 70);
                    background: rgb(24 24 27);
                }

                .seller-main table tbody tr td {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 0.75rem;
                    padding: 0.375rem 0 !important;
                    border: 0;
                    text-align: right;
                }

                .seller-main table tbody tr td[data-label]::before {
                    content: attr(data-label);
                    flex-shrink: 0;
                    font-size: 0.75rem;
                    text-align: left;
                    color: rgb(100 116 139);
                }

                /* Kolom pertama menjadi judul kartu. */
                .seller-main table tbody tr td:first-child {
                    justify-content: flex-start;
                    font-weight: 600;
                    text-align: left;
                }

                .seller-main table tbody tr td:first-child::before {
                    display: none;
                }

                /* Kolom aksi: tombol sejajar dengan lebar sama. */
                .seller-main table tbody tr td[data-label="aksi" i],
                .seller-main table tbody tr td[data-label=""] {
                    display: grid;
                    grid-auto-flow: column;
                    grid-auto-columns: 1fr;
                    gap: 0.5rem;
                    margin-top: 0.25rem;
                    padding-top: 0.5rem !important;
                    border-top: 1px solid rgb(219 234 254);
                }

                .dark .seller-main table tbody tr td[data-label="aksi" i],
                .dark .seller-main table tbody tr td[data-label=""] {
                    border-top-color: rgb(63 63 70);
                }

                .seller-main table tbody tr td[data-label="aksi" i]::before,
                .seller-main table tbody tr td[data-label=""]::before {
                    display: none;
                }

                .seller-main table tbody tr td[data-label="aksi" i] > div,
                .seller-main table tbody tr td[data-label=""] > div {
                    display: contents;
                }

                .seller-main table tbody tr td[data-label="aksi" i] a,
                .seller-main table tbody tr td[data-label="aksi" i] button,
                .seller-main table tbody tr td[data-label=""] a,
                .seller-main table tbody tr td[data-label=""] button {
                    width: 100%;
                    height: 2.25rem;
                    justify-content: center;
                }

                /* Baris kosong ("Belum ada ...") tampil sebagai teks di tengah. */
                .seller-main table tbody tr td[colspan] {
                    display: block;
                    text-align: center;
                }
            }

            /* Pop-up lebih kecil di HP. */
            @media (max-width: 639.98px) {
                dialog {
                    max-width: calc(100vw - 2rem) !important;
                    padding: 1.25rem !important;
                }

                dialog [data-flux-heading] {
                    font-size: 1rem;
                }

                dialog [data-flux-text] {
                    font-size: 0.8125rem;
                }

                dialog [data-flux-button] {
                    height: 2.25rem;
                    font-size: 0.8125rem;
                }
            }
        </style>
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
            
                        {{-- Tombol tema untuk HP; di desktop tombolnya ada di bar atas --}}
            <button
                type="button"
                x-data
                x-on:click="$flux.dark = ! $flux.dark"
                class="mt-2 flex w-full items-center gap-3 rounded-lg border border-white/20 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/10 lg:hidden"
            >
                <flux:icon name="moon" class="size-5 dark:hidden" />
                <flux:icon name="sun" class="hidden size-5 dark:block" />
                <span x-text="$flux.dark ? 'Tema terang' : 'Tema gelap'">Tema gelap</span>
            </button>
        </flux:sidebar>

        {{-- Top bar untuk layar kecil --}}
        <flux:header class="seller-topbar sticky top-3 z-[5] mx-3 mt-3 rounded-xl border border-blue-800! bg-blue-700! px-3 shadow-md lg:hidden dark:border-blue-900! dark:bg-blue-800!">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Toko Saya' }}</flux:heading>
            <flux:spacer />
            <x-admin.user-dropdown />
        </flux:header>

        <flux:main class="seller-main min-w-0">
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Toko Saya' }}</flux:heading>

                    <div class="ml-auto flex items-center gap-3">
                    <x-theme-toggle class="border border-blue-100 bg-white dark:border-zinc-700 dark:bg-zinc-800" />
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

        {{-- Mengisi label kolom pada tabel supaya bisa tampil sebagai kartu di HP --}}
        <script data-navigate-once>
            (function () {
                var queued = false;

                function fill() {
                    queued = false;

                    document.querySelectorAll('.seller-main table').forEach(function (table) {
                        var heads = Array.from(table.querySelectorAll('thead th')).map(function (th) {
                            return th.textContent.trim();
                        });

                        table.querySelectorAll('tbody tr').forEach(function (tr) {
                            Array.from(tr.children).forEach(function (td, i) {
                                if (
                                    td.tagName === 'TD' &&
                                    ! td.hasAttribute('colspan') &&
                                    ! td.hasAttribute('data-label') &&
                                    heads[i] !== undefined
                                ) {
                                    td.setAttribute('data-label', heads[i]);
                                }
                            });
                        });
                    });
                }

                function queue() {
                    if (! queued) {
                        queued = true;
                        requestAnimationFrame(fill);
                    }
                }

                document.addEventListener('DOMContentLoaded', queue);
                document.addEventListener('livewire:navigated', queue);
                new MutationObserver(queue).observe(document.documentElement, { childList: true, subtree: true });
            })();
        </script>

        @fluxScripts
    </body>
</html>