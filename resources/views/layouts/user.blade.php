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

        <style>
            /* Grid tanpa jumlah kolom dasar punya kolom "otomatis" yang ikut melebar mengikuti isi terlebar.
               Paksa satu kolom yang boleh menyempit; kelas seperti sm:grid-cols-2 tetap menang karena ada di layer utilities. */
            @layer base {
                .user-main .grid {
                    grid-template-columns: minmax(0, 1fr);
                }
            }

            .user-main {
                min-width: 0;
            }

            /* Header HP berlatar biru: semua teks dan ikon putih. Lonceng (lingkaran putih) dan avatar tetap gelap. */
            .user-topbar,
            .user-topbar * {
                color: #fff !important;
            }

            .user-topbar .rounded-full,
            .user-topbar .rounded-full * {
                color: #1e3a8a !important;
            }

            .user-topbar [data-flux-avatar],
            .user-topbar [data-flux-avatar] * {
                color: #18181b !important;
            }

            .user-topbar a.rounded-full {
                background-color: #fff !important;
                border-color: #dbeafe !important;
            }

            .user-topbar [data-flux-avatar] {
                background-color: #fff !important;
            }

            .user-topbar [data-flux-menu],
            .user-topbar [data-flux-menu] * {
                color: #27272a !important;
            }

            .dark .user-topbar [data-flux-menu],
            .dark .user-topbar [data-flux-menu] * {
                color: #fafafa !important;
            }

            .user-topbar [data-flux-badge],
            .user-topbar [data-flux-badge] * {
                color: #fff !important;
            }

            /* Modal di HP: kartu kecil di tengah, bukan lembar selebar layar. */
            @media (max-width: 639.98px) {
                dialog {
                    width: calc(100% - 2rem) !important;
                    max-width: 22rem !important;
                    margin: auto !important;
                    padding: 1.25rem !important;
                    border-radius: 1rem !important;
                }

                dialog [data-flux-heading] {
                    font-size: 1rem !important;
                    line-height: 1.5rem !important;
                }

                dialog [data-flux-text] {
                    font-size: 0.8125rem !important;
                    line-height: 1.25rem !important;
                }

                dialog [data-flux-button] {
                    height: 2.25rem !important;
                    padding-inline: 0.875rem !important;
                    font-size: 0.8125rem !important;
                }
            }

            /* Di bawah 1024px (menu samping jadi laci): isi tidak boleh melebar, tabel jadi kartu ringkas per baris. */
            @media (max-width: 1023.98px) {
                .user-main {
                    overflow-x: clip;
                }

                .user-main table {
                    min-width: 0 !important;
                }

                .user-main table,
                .user-main tbody {
                    display: block;
                    width: 100%;
                }

                .user-main thead {
                    position: absolute;
                    width: 1px;
                    height: 1px;
                    overflow: hidden;
                    clip: rect(0 0 0 0);
                }

                .user-main table tbody tr {
                    display: block;
                    width: calc(100% - 1.5rem) !important;
                    box-sizing: border-box !important;
                    margin: 0.5rem 0.75rem !important;
                    padding: 0.5rem 0.75rem !important;
                    border: 1px solid #dbeafe !important;
                    border-radius: 0.75rem !important;
                    background: #fff !important;
                }

                .dark .user-main table tbody tr {
                    border-color: #3f3f46 !important;
                    background: #27272a !important;
                }

                .user-main table tbody tr td {
                    display: block;
                    border: 0 !important;
                }

                .user-main table tbody tr td[data-label] {
                    display: flex !important;
                    align-items: center;
                    justify-content: space-between;
                    gap: 1rem;
                    padding: 0.15rem 0 !important;
                    font-size: 0.875rem;
                    text-align: right;
                }

                .user-main table tbody tr td[data-label]::before {
                    content: attr(data-label);
                    flex: none;
                    margin: 0 !important;
                    font-size: 0.65rem;
                    letter-spacing: 0.04em;
                    text-align: left;
                    text-transform: uppercase;
                    color: #71717a;
                }

                .user-main table tbody tr td[data-label] > .flex {
                    justify-content: flex-end;
                }

                /* Kolom pertama = judul kartu */
                .user-main table tbody tr td[data-label]:first-child {
                    justify-content: flex-start;
                    padding-bottom: 0.5rem !important;
                    font-size: 0.95rem;
                    font-weight: 600;
                    text-align: left;
                }

                .user-main table tbody tr td[data-label]:first-child::before {
                    display: none;
                }

                .user-main table tbody tr td[data-label]:first-child > .flex {
                    justify-content: flex-start;
                }

                /* Kolom Aksi (atau kolom tanpa judul) = deretan tombol selebar kartu */
                .user-main table tbody tr td[data-label="aksi" i],
                .user-main table tbody tr td[data-label=""] {
                    display: block !important;
                    padding-top: 0.5rem !important;
                    text-align: left;
                }

                .user-main table tbody tr td[data-label="aksi" i]::before,
                .user-main table tbody tr td[data-label=""]::before {
                    display: none;
                }

                .user-main table tbody tr td[data-label="aksi" i] > .flex,
                .user-main table tbody tr td[data-label=""] > .flex {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(5rem, 1fr));
                    gap: 0.5rem;
                    width: 100%;
                }

                .user-main table tbody tr td[data-label="aksi" i] > .flex > *,
                .user-main table tbody tr td[data-label=""] > .flex > * {
                    width: 100%;
                    height: 2.25rem !important;
                    justify-content: center;
                    font-size: 0.8125rem;
                }

                /* Baris kosong ("belum ada data") */
                .user-main table tbody tr td[data-full] {
                    padding: 1rem !important;
                    text-align: center;
                }
            }
        </style>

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

                @if (auth()->user()->isAffiliate())
                    <a
                        href="{{ route('affiliate.dashboard') }}"
                        wire:navigate
                        class="{{ $linkBase }} border border-white/20 text-white hover:bg-white/10"
                    >
                        <flux:icon name="megaphone" class="size-5" />
                        <span class="flex flex-1 items-center justify-between">
                            Dashboard Affiliate
                            <span aria-hidden="true">&rarr;</span>
                        </span>
                    </a>
                @else
                    @php($affiliateApplyActive = request()->routeIs('affiliate.apply'))

                    <a
                        href="{{ route('affiliate.apply') }}"
                        wire:navigate
                        @class([$linkBase, $linkActive => $affiliateApplyActive, $linkIdle => ! $affiliateApplyActive])
                    >
                        <flux:icon name="megaphone" class="size-5" />
                        Jadi Affiliate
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

        {{-- Top bar untuk layar kecil: kotak biru --}}
        <flux:header class="user-topbar sticky top-3 z-[5] mx-3 mt-3 rounded-xl border border-blue-800! bg-blue-700! px-3 shadow-md lg:hidden dark:border-blue-900! dark:bg-blue-800!">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Akun Saya' }}</flux:heading>
            <flux:spacer />

            <a
                href="{{ route('chat') }}"
                wire:navigate
                aria-label="Chat Penjual"
                class="relative me-2 flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-blue-900"
            >
                <flux:icon name="bell" class="size-5" />
                <span class="absolute -end-1 -top-1">
                    <livewire:pages::chat.unread-badge />
                </span>
            </a>

            <x-admin.user-dropdown />
        </flux:header>

        <flux:main class="user-main">
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <div>
                    {{-- Dashboard punya judul sapaan sendiri --}}
                    @unless (request()->routeIs('user.dashboard'))
                        <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Akun Saya' }}</flux:heading>
                    @endunless
                </div>

                <div class="ml-auto flex items-center gap-3">
                                        <x-theme-toggle class="border border-blue-100 bg-white dark:border-zinc-700 dark:bg-zinc-800" />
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

        {{-- Tabel jadi kartu di HP: isi data-label tiap sel dari judul kolomnya (dan tandai sel baris kosong). --}}
        <script data-navigate-once>
            (() => {
                const fill = () => {
                    document.querySelectorAll('.user-main table').forEach((table) => {
                        const heads = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());

                        if (heads.length === 0) {
                            return;
                        }

                        table.querySelectorAll('tbody tr').forEach((row) => {
                            Array.from(row.children).forEach((cell, index) => {
                                if (cell.tagName !== 'TD') {
                                    return;
                                }

                                if (cell.hasAttribute('colspan')) {
                                    if (! cell.hasAttribute('data-full')) {
                                        cell.setAttribute('data-full', '');
                                    }

                                    return;
                                }

                                const label = heads[index] ?? '';

                                if (cell.getAttribute('data-label') !== label) {
                                    cell.setAttribute('data-label', label);
                                }
                            });
                        });
                    });
                };

                let queued = false;

                const schedule = () => {
                    if (queued) {
                        return;
                    }

                    queued = true;

                    requestAnimationFrame(() => {
                        queued = false;
                        fill();
                    });
                };

                new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });

                document.addEventListener('livewire:navigated', schedule);
                schedule();
            })();
        </script>

        @fluxScripts
    </body>
</html>