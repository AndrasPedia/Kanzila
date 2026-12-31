<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body
        x-data="{ open: false }"
        x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
        x-on:keydown.escape.window="open = false"
        class="flex min-h-screen flex-col bg-white text-slate-700 antialiased dark:bg-zinc-900 dark:text-zinc-300"
    >
        {{-- Bar promo (diatur admin di Pengaturan Toko) --}}
        <x-shop.promo-bar />

        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" wire:navigate class="min-w-0">
                    <x-store-logo
                        image-class="size-9"
                        name-class="text-xl font-bold tracking-tight text-blue-800 dark:text-blue-400"
                        :hide-name-on-mobile="true"
                    />
                </a>

                {{-- Menu desktop --}}
                <nav class="mx-auto hidden items-center gap-6 text-sm font-medium md:flex lg:gap-9">
                    <a href="{{ route('home') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('home'),
                        'border-transparent' => ! request()->routeIs('home'),
                    ])>Beranda</a>

                    <a href="{{ route('products') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('products', 'shop.product'),
                        'border-transparent' => ! request()->routeIs('products', 'shop.product'),
                    ])>Produk</a>

                    <a href="{{ route('stores') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('stores', 'store.show'),
                        'border-transparent' => ! request()->routeIs('stores', 'store.show'),
                    ])>Toko</a>

                    <a href="{{ route('about') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('about'),
                        'border-transparent' => ! request()->routeIs('about'),
                    ])>Tentang</a>

                    <a href="{{ route('faq') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('faq'),
                        'border-transparent' => ! request()->routeIs('faq'),
                    ])>FAQ</a>

                    <a href="{{ route('blog') }}" wire:navigate @class([
                        'border-b-2 py-1 transition hover:text-blue-800 dark:hover:text-blue-400',
                        'border-blue-800 text-blue-800 dark:border-blue-400 dark:text-blue-400' => request()->routeIs('blog', 'blog.show'),
                        'border-transparent' => ! request()->routeIs('blog', 'blog.show'),
                    ])>Blog</a>
                </nav>

                <div class="ms-auto flex items-center gap-2 md:ms-0">
                    {{-- Cari produk --}}
                    <form action="{{ route('search') }}" method="GET" class="hidden lg:block">
                        <input
                            type="search"
                            name="search"
                            placeholder="Cari produk & toko"
                            aria-label="Cari produk atau toko"
                            class="h-10 w-44 rounded-full border border-slate-300 bg-white px-4 text-center text-sm text-blue-950 placeholder:text-blue-800 focus:w-56 focus:border-blue-700 focus:text-start focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200 dark:placeholder:text-blue-400"
                        >
                    </form>

                    {{-- Tema terang / gelap (desktop; di HP ada di dalam panel menu) --}}
                    <x-theme-toggle class="hidden md:inline-flex" />

                    {{-- Menu akun (desktop; di HP ada di dalam panel menu) --}}
                    @auth
                        <div class="hidden md:block">
                            <x-shop.user-menu />
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="hidden px-3 py-2 text-sm font-medium text-blue-950 hover:text-blue-800 md:inline-block dark:text-zinc-200">Masuk</a>
                    @endauth

                    <livewire:pages::shop.cart-badge />

                    {{-- Tombol menu mobile --}}
                    <button
                        type="button"
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100 md:hidden dark:text-zinc-300 dark:hover:bg-zinc-800"
                        aria-label="Buka menu"
                        x-bind:aria-expanded="open"
                        x-on:click="open = true"
                    >
                        <flux:icon name="bars-3" class="size-6" />
                    </button>
                </div>
            </div>
        </header>

        {{-- Panel menu mobile (dari kanan). Sengaja di luar <header> karena backdrop-blur-nya memengaruhi posisi fixed. --}}
        @php
            $mobileLinks = [
                ['home', 'Beranda', 'home', ['home']],
                ['products', 'Produk', 'shopping-bag', ['products', 'shop.product']],
                ['stores', 'Toko', 'building-storefront', ['stores', 'store.show']],
                ['about', 'Tentang', 'information-circle', ['about']],
                ['faq', 'FAQ', 'question-mark-circle', ['faq']],
                ['blog', 'Blog', 'newspaper', ['blog', 'blog.show']],
            ];

            $accountLinks = [];

            if (auth()->check()) {
                $accountLinks = auth()->user()->isAdmin()
                    ? [
                        ['admin.dashboard', 'Dashboard Admin', 'squares-2x2', false],
                        ['profile.edit', 'Pengaturan', 'cog', true],
                    ]
                    : [
                        ['user.dashboard', 'Dashboard', 'squares-2x2', true],
                        ['account.profile', 'Akun Saya', 'user', true],
                        ['account.addresses', 'Alamat Saya', 'map-pin', true],
                        ['orders.index', 'Pesanan Saya', 'shopping-bag', true],
                    ];
            }
        @endphp

        <div x-show="open" x-cloak class="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div
                x-show="open"
                x-transition.opacity
                x-on:click="open = false"
                class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"
            ></div>

            <aside
                x-show="open"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="absolute inset-y-0 end-0 flex w-72 max-w-[85%] flex-col border-s border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900"
            >
                <div class="flex h-16 shrink-0 items-center justify-between gap-3 px-4">
                    <a href="{{ route('home') }}" wire:navigate x-on:click="open = false" class="min-w-0">
                        <x-store-logo image-class="size-8" name-class="text-lg font-bold tracking-tight text-blue-800 dark:text-blue-400" />
                    </a>

                    <button
                        type="button"
                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-zinc-400 dark:hover:bg-zinc-800"
                        aria-label="Tutup menu"
                        x-on:click="open = false"
                    >
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-4 pb-4">
                    @auth
                        <div class="flex items-center gap-3 rounded-xl bg-blue-50 px-3 py-2.5 dark:bg-zinc-800">
                            <flux:avatar class="shrink-0" :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-blue-950 dark:text-white">{{ auth()->user()->name }}</div>
                                <div class="truncate text-xs text-slate-500 dark:text-zinc-400">{{ auth()->user()->email }}</div>
                            </div>
                        </div>
                    @endauth

                    <form action="{{ route('search') }}" method="GET">
                        <input
                            type="search"
                            name="search"
                            placeholder="Cari produk atau toko"
                            aria-label="Cari produk atau toko"
                            class="h-10 w-full rounded-full border border-slate-300 bg-white px-4 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800"
                        >
                    </form>

                    <nav class="flex flex-col gap-1 text-sm font-medium">
                        @foreach ($mobileLinks as [$routeName, $label, $icon, $activeRoutes])
                            @php($active = request()->routeIs(...$activeRoutes))

                            <a
                                href="{{ route($routeName) }}"
                                wire:navigate
                                x-on:click="open = false"
                                @class([
                                    'flex items-center gap-3 rounded-xl px-2 py-2 transition',
                                    'bg-blue-50 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300' => $active,
                                    'text-slate-700 hover:bg-slate-50 dark:text-zinc-200 dark:hover:bg-zinc-800' => ! $active,
                                ])
                            >
                                <span @class([
                                    'flex size-9 shrink-0 items-center justify-center rounded-lg',
                                    'bg-blue-700 text-white' => $active,
                                    'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' => ! $active,
                                ])>
                                    <flux:icon :name="$icon" class="size-5" />
                                </span>
                                {{ $label }}
                            </a>
                        @endforeach

                        @guest
                            <a href="{{ route('login') }}" x-on:click="open = false" class="flex items-center gap-3 rounded-xl px-2 py-2 text-slate-700 transition hover:bg-slate-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400">
                                    <flux:icon name="arrow-right-end-on-rectangle" class="size-5" />
                                </span>
                                Masuk
                            </a>

                            <a href="{{ route('register') }}" x-on:click="open = false" class="flex items-center gap-3 rounded-xl px-2 py-2 text-slate-700 transition hover:bg-slate-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400">
                                    <flux:icon name="user-plus" class="size-5" />
                                </span>
                                Daftar
                            </a>
                        @endguest
                    </nav>

                    @auth
                        <div>
                            <div class="px-2 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Akun</div>

                            <nav class="flex flex-col gap-1 text-sm font-medium">
                                @foreach ($accountLinks as [$routeName, $label, $icon, $navigate])
                                    <a
                                        href="{{ route($routeName) }}"
                                        @if ($navigate) wire:navigate @endif
                                        x-on:click="open = false"
                                        class="flex items-center gap-3 rounded-xl px-2 py-2 text-slate-700 transition hover:bg-slate-50 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                    >
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400">
                                            <flux:icon :name="$icon" class="size-5" />
                                        </span>
                                        {{ $label }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endauth
                </div>

                <div class="shrink-0 space-y-2 border-t border-slate-200 p-4 dark:border-zinc-700">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-red-200 text-sm font-medium text-red-600 transition hover:bg-red-50 dark:border-red-900/60 dark:text-red-400 dark:hover:bg-red-950/40"
                            >
                                <flux:icon name="arrow-right-start-on-rectangle" class="size-5" />
                                Keluar
                            </button>
                        </form>
                    @endauth

                    {{-- Tema terang / gelap --}}
                    <button
                        type="button"
                        x-on:click="$flux.dark = ! $flux.dark"
                        class="flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 text-sm font-medium text-blue-950 transition hover:bg-slate-50 dark:border-zinc-600 dark:text-white dark:hover:bg-zinc-800"
                    >
                        <flux:icon name="moon" class="size-5 dark:hidden" />
                        <flux:icon name="sun" class="hidden size-5 dark:block" />
                        Ganti tema terang/gelap
                    </button>
                </div>
            </aside>
        </div>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        @php($footerCategories = \App\Models\Category::query()->orderBy('name')->limit(6)->get())
        @php($footerEmail = \App\Support\StoreSettings::get('footer_email'))
        @php($footerPhone = \App\Support\StoreSettings::get('footer_phone'))
        @php($footerAddress = \App\Support\StoreSettings::get('footer_address'))
        @php($footerCopyright = \App\Support\StoreSettings::get('footer_copyright'))

        <footer class="mt-8 border-t border-slate-200 bg-blue-50 dark:border-zinc-700 dark:bg-zinc-950">
            <div class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-4 lg:px-8">
                <div class="md:col-span-1">
                    <a href="{{ route('home') }}" wire:navigate>
                        <x-store-logo image-class="size-9" name-class="text-xl font-bold tracking-tight text-blue-800 dark:text-blue-400" />
                    </a>
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-500">{{ \App\Support\StoreSettings::footerAbout() }}</p>

                    @if ($footerEmail || $footerPhone || $footerAddress)
                        <div class="mt-5">
                            <h3 class="text-sm font-semibold text-blue-950 dark:text-white">Hubungi kami</h3>

                            <ul class="mt-3 space-y-2 text-sm text-slate-500">
                                @if ($footerEmail)
                                    <li class="flex items-start gap-2">
                                        <flux:icon name="envelope" class="mt-0.5 size-4 shrink-0" />
                                        <a href="mailto:{{ $footerEmail }}" class="break-all hover:text-blue-800 dark:hover:text-blue-400">{{ $footerEmail }}</a>
                                    </li>
                                @endif

                                @if ($footerPhone)
                                    <li class="flex items-start gap-2">
                                        <flux:icon name="phone" class="mt-0.5 size-4 shrink-0" />
                                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $footerPhone) }}" class="hover:text-blue-800 dark:hover:text-blue-400">{{ $footerPhone }}</a>
                                    </li>
                                @endif

                                @if ($footerAddress)
                                    <li class="flex items-start gap-2">
                                        <flux:icon name="map-pin" class="mt-0.5 size-4 shrink-0" />
                                        <span class="whitespace-pre-line">{{ $footerAddress }}</span>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    <livewire:pages::shop.newsletter-form variant="footer" />
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-blue-950 dark:text-white">Belanja</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        @forelse ($footerCategories as $footerCategory)
                            <li>
                                <a href="{{ route('products', ['category' => $footerCategory->slug]) }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">
                                    {{ $footerCategory->name }}
                                </a>
                            </li>
                        @empty
                            <li>Belum ada kategori</li>
                        @endforelse
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-blue-950 dark:text-white">Toko</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        <li><a href="{{ route('stores') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">Daftar toko</a></li>
                        <li><a href="{{ route('about') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">Tentang kami</a></li>
                        <li><a href="{{ route('faq') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">FAQ</a></li>
                        <li><a href="{{ route('blog') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">Blog</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-blue-950 dark:text-white">Akun</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        @auth
                            <li><a href="{{ route('cart') }}" wire:navigate class="hover:text-blue-800 dark:hover:text-blue-400">Keranjang</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-blue-800 dark:hover:text-blue-400">Masuk</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-blue-800 dark:hover:text-blue-400">Daftar</a></li>
                        @endauth
                    </ul>
                </div>
            </div>

            <div class="border-t border-blue-100 py-5 text-center text-xs text-slate-500 dark:border-zinc-800">
                @if ($footerCopyright)
                    {{ $footerCopyright }}
                @else
                    &copy; {{ date('Y') }} {{ config('app.name') }}. Semua hak dilindungi.
                @endif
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