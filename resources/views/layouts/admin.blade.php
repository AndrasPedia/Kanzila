<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')

        <style>
            /* Grid tanpa jumlah kolom dasar punya kolom "otomatis" yang ikut melebar mengikuti isi terlebar.
               Paksa satu kolom yang boleh menyempit; kelas seperti sm:grid-cols-2 tetap menang karena ada di layer utilities. */
            @layer base {
                .admin-main .grid {
                    grid-template-columns: minmax(0, 1fr);
                }
            }

            /* Header HP berlatar biru: semua teks dan ikon putih. Lonceng (lingkaran putih) dan avatar tetap gelap. */
            .admin-topbar,
            .admin-topbar * {
                color: #fff !important;
            }

            .admin-topbar .rounded-full,
            .admin-topbar .rounded-full * {
                color: #1e3a8a !important;
            }

            .admin-topbar [data-flux-avatar],
            .admin-topbar [data-flux-avatar] * {
                color: #18181b !important;
            }

                .admin-topbar a.rounded-full {
                background-color: #fff !important;
                border-color: #dbeafe !important;
            }

            .admin-topbar [data-flux-avatar] {
                background-color: #fff !important;
            }

            .admin-topbar [data-flux-menu],
            .admin-topbar [data-flux-menu] * {
                color: #27272a !important;
            }

            .dark .admin-topbar [data-flux-menu],
            .dark .admin-topbar [data-flux-menu] * {
                color: #fafafa !important;
            }            

            /* Kartu tabel di HP: judul di atas, label kiri / isi kanan, tombol aksi satu baris di bawah. */
            @media (max-width: 1023.98px) {
                .admin-main table tbody tr {
                    margin: 0.75rem !important;
                    padding: 0.25rem 0.875rem 0.75rem !important;
                    border: 1px solid #dbeafe !important;
                    border-radius: 0.75rem !important;
                    background: #fff !important;
                    box-shadow: 0 1px 2px rgb(30 58 138 / 0.06);
                }

                .dark .admin-main table tbody tr {
                    border-color: #3f3f46 !important;
                    background: #27272a !important;
                }

                .admin-main table tbody tr td[data-label] {
                    display: flex !important;
                    align-items: center;
                    justify-content: space-between;
                    gap: 1rem;
                    padding: 0.5rem 0 !important;
                    border: 0 !important;
                    text-align: right;
                }

                .admin-main table tbody tr td[data-label] + td[data-label] {
                    border-top: 1px solid #f4f4f5 !important;
                }

                .dark .admin-main table tbody tr td[data-label] + td[data-label] {
                    border-top-color: #3f3f46 !important;
                }

                .admin-main table tbody tr td[data-label]::before {
                    flex: none;
                    margin: 0 !important;
                    font-size: 0.7rem;
                    letter-spacing: 0.04em;
                    text-align: left;
                    text-transform: uppercase;
                    color: #71717a;
                }

                .admin-main table tbody tr td[data-label] > .flex {
                    justify-content: flex-end;
                }

                /* Kolom pertama = judul kartu */
                .admin-main table tbody tr td[data-label]:first-child {
                    justify-content: flex-start;
                    padding-bottom: 0.75rem !important;
                    font-weight: 600;
                    text-align: left;
                }

                .admin-main table tbody tr td[data-label]:first-child::before {
                    display: none;
                }

                .admin-main table tbody tr td[data-label]:first-child > .flex {
                    justify-content: flex-start;
                }

                /* Kolom Aksi (atau kolom tanpa judul) = deretan tombol selebar kartu */
                .admin-main table tbody tr td[data-label="aksi" i],
                .admin-main table tbody tr td[data-label=""] {
                    display: block !important;
                    padding-top: 0.75rem !important;
                    text-align: left;
                }

                .admin-main table tbody tr td[data-label="aksi" i]::before,
                .admin-main table tbody tr td[data-label=""]::before {
                    display: none;
                }

                .admin-main table tbody tr td[data-label="aksi" i] > .flex,
                .admin-main table tbody tr td[data-label=""] > .flex {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(5rem, 1fr));
                    gap: 0.5rem;
                    width: 100%;
                }

                .admin-main table tbody tr td[data-label="aksi" i] > .flex > *,
                .admin-main table tbody tr td[data-label=""] > .flex > * {
                    width: 100%;
                    justify-content: center;
                }
            }

            /* Kartu tabel di HP, versi ringkas. */
            @media (max-width: 1023.98px) {
                .admin-main table tbody tr {
                    margin: 0.5rem 0.75rem !important;
                    width: calc(100% - 1.5rem) !important;
                    box-sizing: border-box !important;
                    padding: 0.5rem 0.75rem !important;
                    box-shadow: none;
                }

                .admin-main table tbody tr td[data-label] {
                    padding: 0.15rem 0 !important;
                    font-size: 0.875rem;
                }

                .admin-main table tbody tr td[data-label] + td[data-label] {
                    border-top: 0 !important;
                }

                .admin-main table tbody tr td[data-label]::before {
                    font-size: 0.65rem;
                }

                .admin-main table tbody tr td[data-label]:first-child {
                    padding-bottom: 0.5rem !important;
                    font-size: 0.95rem;
                }

                .admin-main table tbody tr td[data-label="aksi" i],
                .admin-main table tbody tr td[data-label=""] {
                    padding-top: 0.5rem !important;
                }

                .admin-main table tbody tr td[data-label="aksi" i] > .flex > *,
                .admin-main table tbody tr td[data-label=""] > .flex > * {
                    height: 2.25rem !important;
                    font-size: 0.8125rem;
                }

                .admin-main table tbody tr td[data-label="penjual" i],
                .admin-main table tbody tr td[data-label="kategori" i] {
                    display: none !important;
                }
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

                dialog[data-flux-modal] [data-flux-heading] {
                    font-size: 1rem !important;
                    line-height: 1.5rem !important;
                }

                dialog[data-flux-modal] [data-flux-text] {
                    font-size: 0.8125rem !important;
                    line-height: 1.25rem !important;
                }

                dialog[data-flux-modal] [data-flux-button] {
                    height: 2.25rem !important;
                    padding-inline: 0.875rem !important;
                    font-size: 0.8125rem !important;
                }
            }

            /* Di bawah 1024px (menu samping jadi laci): isi tidak boleh melebar, tabel jadi kartu per baris. */
            @media (max-width: 1023.98px) {
                .admin-main {
                    min-width: 0;
                    overflow-x: clip;
                }

                .admin-main table,
                .admin-main tbody,
                .admin-main tr,
                .admin-main td {
                    display: block;
                    width: 100%;
                }

                /* Judul kolom disembunyikan dari mata, tetap terbaca pembaca layar. */
                .admin-main thead {
                    position: absolute;
                    width: 1px;
                    height: 1px;
                    overflow: hidden;
                    clip: rect(0 0 0 0);
                    white-space: nowrap;
                }

                .admin-main tbody tr {
                    padding: 0.875rem 1.25rem;
                }

                .admin-main td {
                    padding: 0.25rem 0 !important;
                    text-align: left !important;
                    white-space: normal !important;
                    overflow-wrap: anywhere;
                }

                .admin-main td[data-label]::before {
                    content: attr(data-label);
                    display: block;
                    margin-bottom: 0.125rem;
                    font-size: 0.6875rem;
                    font-weight: 500;
                    letter-spacing: 0.04em;
                    text-transform: uppercase;
                    opacity: 0.55;
                }

                /* Baris kosong ("Tidak ada data") dan sejenisnya. */
                .admin-main td[data-full] {
                    text-align: center !important;
                }

                /* Tombol aksi di dalam sel: rata kiri dan boleh turun baris. */
                .admin-main td > .flex {
                    flex-wrap: wrap;
                    justify-content: flex-start !important;
                }
            }
        </style>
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
                ['Affiliate', 'megaphone', 'admin.affiliates', ['admin.affiliates']],
                ['Komisi', 'banknotes', 'admin.commissions', ['admin.commissions']],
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
        <flux:header class="admin-topbar sticky top-3 z-[5] mx-3 mt-3 rounded-xl border border-blue-800! bg-blue-700! px-3 shadow-md lg:hidden dark:border-blue-900! dark:bg-blue-800!">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:heading class="truncate">{{ $title ?? 'Admin' }}</flux:heading>
            <flux:spacer />

            <a
                href="{{ route('admin.chat') }}"
                wire:navigate
                aria-label="Pesan"
                class="relative me-2 flex size-9 shrink-0 items-center justify-center rounded-full border border-blue-100 bg-white text-blue-900 transition hover:bg-blue-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
            >
                <flux:icon name="bell" class="size-5" />
                <span class="absolute -end-1 -top-1">
                    <livewire:pages::chat.unread-badge />
                </span>
            </a>

            <x-admin.user-dropdown />
        </flux:header>

        <flux:main class="admin-main">
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <div>
                    {{-- Dashboard punya judul sapaan sendiri --}}
                    @unless (request()->routeIs('admin.dashboard'))
                        <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Admin' }}</flux:heading>
                    @endunless
                </div>

                <div class="ml-auto flex items-center gap-3">
                                        <x-theme-toggle class="border border-blue-100 bg-white dark:border-zinc-700 dark:bg-zinc-800" />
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

        {{-- Isi label tiap sel tabel dari judul kolomnya, dipakai tampilan kartu di HP. --}}
        <script data-navigate-once>
            (() => {
                let queued = false;

                const label = (table) => {
                    const heads = [];

                    table.querySelectorAll('thead th').forEach((th) => {
                        const text = th.textContent.trim();

                        for (let n = 0; n < (th.colSpan || 1); n++) {
                            heads.push(text);
                        }
                    });

                    if (heads.length === 0) {
                        return;
                    }

                    table.querySelectorAll('tbody tr').forEach((row) => {
                        let index = 0;

                        Array.from(row.children).forEach((cell) => {
                            const span = cell.colSpan || 1;

                            if (cell.tagName === 'TD') {
                                if (span > 1) {
                                    if (!cell.hasAttribute('data-full')) {
                                        cell.setAttribute('data-full', '');
                                    }
                                } else if (heads[index] && cell.dataset.label !== heads[index]) {
                                    cell.dataset.label = heads[index];
                                }
                            }

                            index += span;
                        });
                    });
                };

                const run = () => {
                    queued = false;
                    document.querySelectorAll('.admin-main table').forEach(label);
                };

                const queue = () => {
                    if (!queued) {
                        queued = true;
                        requestAnimationFrame(run);
                    }
                };

                document.addEventListener('DOMContentLoaded', queue);
                document.addEventListener('livewire:navigated', queue);

                // Livewire mengganti isi halaman tanpa memuat ulang: pasang label lagi bila perlu.
                new MutationObserver(queue).observe(document.documentElement, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['data-label'],
                });
            })();
        </script>

        @fluxScripts
    </body>
</html>