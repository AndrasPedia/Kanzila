<flux:dropdown position="bottom" align="end">
    <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

    <flux:menu>
        <flux:menu.radio.group>
            <div class="p-0 text-sm font-normal">
                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                    <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                    <div class="grid flex-1 text-start text-sm leading-tight">
                        <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                        <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                    </div>
                </div>
            </div>
        </flux:menu.radio.group>

        <flux:menu.separator />

        <flux:menu.radio.group>
            @if (auth()->user()->isAdmin())
                <flux:menu.item :href="route('admin.dashboard')" icon="squares-2x2">Dashboard Admin</flux:menu.item>
                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>Pengaturan</flux:menu.item>
            @else
                <flux:menu.item :href="route('user.dashboard')" icon="squares-2x2" wire:navigate>Dashboard</flux:menu.item>
                <flux:menu.item :href="route('account.profile')" icon="user" wire:navigate>Akun Saya</flux:menu.item>
                <flux:menu.item :href="route('account.addresses')" icon="map-pin" wire:navigate>Alamat Saya</flux:menu.item>
                <flux:menu.item :href="route('orders.index')" icon="shopping-bag" wire:navigate>Pesanan Saya</flux:menu.item>
            @endif
        </flux:menu.radio.group>

        <flux:menu.separator />

        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <flux:menu.item
                as="button"
                type="submit"
                icon="arrow-right-start-on-rectangle"
                class="w-full cursor-pointer"
                data-test="logout-button"
            >
                Keluar
            </flux:menu.item>
        </form>
    </flux:menu>
</flux:dropdown>