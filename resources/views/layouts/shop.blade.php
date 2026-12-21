<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-white text-slate-700 antialiased dark:bg-zinc-900 dark:text-zinc-300">
        {{-- Bar promo (diatur admin di Pengaturan Toko) --}}
        <x-shop.promo-bar />

        <header
            x-data="{ open: false }"
            class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90"
        >
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" wire:navigate>
                    <x-store-logo image-class="size-9" name-class="text-xl font-bold tracking-tight text-blue-800 dark:text-blue-400" />
                </a>

                {{-- Menu desktop --}}
                <nav class="mx-auto hidden items-center gap-9 text-sm font-medium md:flex">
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
                    <form action="{{ route('products') }}" method="GET" class="hidden lg:block">
                        <input
                            type="search"
                            name="search"
                            placeholder="Cari produk"
                            aria-label="Cari produk"
                            class="h-10 w-36 rounded-full border border-slate-300 bg-white px-5 text-center text-sm text-blue-950 placeholder:text-blue-800 focus:w-52 focus:border-blue-700 focus:text-start focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200 dark:placeholder:text-blue-400"
                        >
                    </form>

                    @auth
                        <x-shop.user-menu />
                    @else
                        <a href="{{ route('login') }}" class="hidden px-3 py-2 text-sm font-medium text-blue-950 hover:text-blue-800 sm:inline-block dark:text-zinc-200">Masuk</a>
                    @endauth

                    <livewire:pages::shop.cart-badge />

                    {{-- Tombol menu mobile --}}
                    <button
                        type="button"
                        class="inline-flex size-10 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100 md:hidden dark:text-zinc-300 dark:hover:bg-zinc-800"
                        aria-label="Buka menu"
                        x-on:click="open = ! open"
                    >
                        <flux:icon name="bars-3" class="size-6" x-show="! open" />
                        <flux:icon name="x-mark" class="size-6" x-show="open" x-cloak />
                    </button>
                </div>
            </div>

            {{-- Menu mobile --}}
            <div x-show="open" x-cloak x-transition class="border-t border-slate-200 bg-white px-4 py-4 md:hidden dark:border-zinc-700 dark:bg-zinc-900">
                <form action="{{ route('products') }}" method="GET" class="mb-4">
                    <input
                        type="search"
                        name="search"
                        placeholder="Cari produk"
                        class="h-10 w-full rounded-full border border-slate-300 bg-white px-4 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 dark:border-zinc-600 dark:bg-zinc-800"
                    >
                </form>

                <nav class="flex flex-col gap-1 text-sm font-medium">
                    <a href="{{ route('home') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Beranda</a>
                    <a href="{{ route('products') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Produk</a>
                    <a href="{{ route('about') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Tentang</a>
                    <a href="{{ route('faq') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">FAQ</a>
                    <a href="{{ route('blog') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Blog</a>
                    @guest
                        <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Masuk</a>
                        <a href="{{ route('register') }}" class="rounded-lg px-3 py-2 hover:bg-blue-50 dark:hover:bg-zinc-800">Daftar</a>
                    @endguest
                </nav>
            </div>
        </header>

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