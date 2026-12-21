<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-zinc-200 dark:border-zinc-700" aria-label="Menu akun">
    @foreach ([['Profil', 'account.profile'], ['Alamat', 'account.addresses']] as [$label, $route])
        <a
            href="{{ route($route) }}"
            wire:navigate
            @class([
                '-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition',
                'border-zinc-900 text-zinc-900 dark:border-white dark:text-white' => request()->routeIs($route),
                'border-transparent text-zinc-500 hover:text-zinc-900 dark:hover:text-white' => ! request()->routeIs($route),
            ])
        >
            {{ $label }}
        </a>
    @endforeach
</nav>