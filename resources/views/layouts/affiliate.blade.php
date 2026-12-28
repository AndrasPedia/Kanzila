<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-blue-50/60 dark:bg-zinc-900">
        @php
            $profile = auth()->user()->affiliateProfile;

            $menu = [
                ['Dashboard', 'home', 'affiliate.dashboard', ['affiliate.dashboard']],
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
                <a href="{{ route('affiliate.dashboard') }}" wire:navigate class="flex items-center gap-2 px-2">
                    <x-store-logo image-class="size-8 bg-white p-0.5" name-class="text-xl font-bold tracking-tight text-white" />
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-blue-300">Affiliate</span>
                </a>

                <flux:sidebar.collapse class="text-white lg:hidden" />
            </flux:sidebar.header>

            <div class="mx-1 flex items-center gap-3 rounded-lg bg-white/10 px-3 py-2">
                <flux:avatar :name="auth()->user()->name" size="sm" />
                <div class="min-w-0">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-blue-300/80">Kode referral</div>
                    <div class="truncate font-mono text-sm font-semibold text-white">{{ $profile?->code ?? 'Belum dibuat' }}</div>
                </div>
            </div>

            <nav class="mt-2 flex flex-col gap-1">
                <div class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-blue-300/70">Affiliate</div>

                @foreach ($menu as [$label, $icon, $routeName, $patterns])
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
            <flux:heading class="truncate">{{ $title ?? 'Affiliate' }}</flux:heading>
            <flux:spacer />
            <x-admin.user-dropdown />
        </flux:header>

        <flux:main>
            {{-- Top bar untuk layar besar --}}
            <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
                <flux:heading size="xl" level="1" class="text-blue-950 dark:text-white">{{ $title ?? 'Affiliate' }}</flux:heading>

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