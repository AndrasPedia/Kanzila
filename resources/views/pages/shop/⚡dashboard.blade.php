<?php

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Dashboard')] class extends Component {
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * @return array{total: int, active: int, spent: int, cart: int}
     */
    #[Computed]
    public function stats(): array
    {
        $user = $this->currentUser();

        $activeStatuses = [
            OrderStatus::Pending->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
        ];

        return [
            'total' => $user->orders()->count(),
            'active' => $user->orders()->whereIn('status', $activeStatuses)->count(),
            'spent' => (int) $user->orders()
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->sum('total_amount'),
            'cart' => (int) CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
                ->sum('quantity'),
        ];
    }

    /**
     * Jumlah pesanan per status, kunci berupa nilai status (mis. 'pending').
     *
     * @return array<string, int>
     */
    #[Computed]
    public function statusCounts(): array
    {
        return DB::table('orders')
            ->where('user_id', $this->currentUser()->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function recentOrders(): Collection
    {
        return $this->currentUser()->orders()->latest()->limit(5)->get();
    }

    #[Computed]
    public function defaultAddress(): ?Address
    {
        return $this->currentUser()->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->first();
    }
}; ?>

<div class="w-full min-w-0 space-y-6 sm:space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between sm:gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-blue-950 sm:text-3xl dark:text-white">
                Halo, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}!
            </h1>
            <p class="mt-1 text-sm text-blue-900/70 dark:text-zinc-400">Ringkasan akun dan pesanan Anda.</p>
        </div>

        <a
            href="{{ route('home') }}"
            wire:navigate
            class="inline-flex items-center justify-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
        >
            Lanjut Belanja
        </a>
    </div>

    {{-- Kartu angka --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card label="Total Pesanan" :value="$this->stats['total']" icon="shopping-bag" />
        <x-admin.stat-card label="Pesanan Berlangsung" :value="$this->stats['active']" icon="clock" tone="warning" />
        <x-admin.stat-card label="Total Belanja" :value="\App\Support\Rupiah::format($this->stats['spent'])" icon="banknotes" />
        <x-admin.stat-card label="Barang di Keranjang" :value="$this->stats['cart']" icon="shopping-cart" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <div class="min-w-0 lg:col-span-2">
            <x-admin.panel title="Pesanan Terbaru" flush>
                @if ($this->recentOrders->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm text-blue-900/70 dark:text-zinc-400">Belum ada pesanan. Yuk mulai belanja!</p>
                        <a
                            href="{{ route('home') }}"
                            wire:navigate
                            class="mt-4 inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
                        >
                            Lihat Produk
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                                <tr>
                                    <th class="px-5 py-3 font-medium">No. Pesanan</th>
                                    <th class="px-5 py-3 font-medium">Tanggal</th>
                                    <th class="px-5 py-3 font-medium">Total</th>
                                    <th class="px-5 py-3 font-medium">Status</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                                @foreach ($this->recentOrders as $order)
                                    <tr wire:key="recent-{{ $order->id }}">
                                        <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                                        <td class="px-5 py-3">{{ $order->created_at->format('d/m/Y') }}</td>
                                        <td class="px-5 py-3">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                        <td class="px-5 py-3">
                                            <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                        </td>
                                        <td class="px-5 py-3 text-end">
                                            <a
                                                href="{{ route('orders.show', $order) }}"
                                                wire:navigate
                                                class="inline-flex items-center rounded-full border border-blue-200 px-3 py-1 text-xs font-medium text-blue-800 transition hover:bg-blue-50"
                                            >
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-blue-100 px-5 py-3 text-end dark:border-zinc-700">
                        <a href="{{ route('orders.index') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Lihat semua pesanan</a>
                    </div>
                @endif
            </x-admin.panel>
        </div>

        <div class="min-w-0 space-y-6">
            {{-- Ringkasan status --}}
            <x-admin.panel title="Status Pesanan">
                <ul class="mt-3 space-y-3">
                    @foreach (\App\Enums\OrderStatus::cases() as $status)
                        <li class="flex items-center justify-between" wire:key="status-{{ $status->value }}">
                            <flux:badge :color="$status->color()" size="sm">{{ $status->label() }}</flux:badge>
                            <span class="text-sm font-semibold text-blue-950 dark:text-white">
                                {{ $this->statusCounts[$status->value] ?? 0 }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-admin.panel>

            {{-- Alamat utama --}}
            <x-admin.panel title="Alamat Utama">
                @if ($this->defaultAddress)
                    <div class="mt-3 space-y-1 text-sm">
                        <div class="font-medium text-blue-950 dark:text-white">
                            {{ $this->defaultAddress->recipient_name }}
                            <span class="font-normal text-blue-900/60 dark:text-zinc-400">&middot; {{ $this->defaultAddress->label }}</span>
                        </div>
                        <div>{{ $this->defaultAddress->phone }}</div>
                        <div class="break-words text-blue-900/70 dark:text-zinc-400">
                            {{ $this->defaultAddress->address }}, {{ $this->defaultAddress->city }},
                            {{ $this->defaultAddress->province }} {{ $this->defaultAddress->postal_code }}
                        </div>
                    </div>

                    <a
                        href="{{ route('account.addresses') }}"
                        wire:navigate
                        class="mt-4 inline-flex items-center rounded-full border border-blue-200 px-4 py-1.5 text-sm font-medium text-blue-800 transition hover:bg-blue-50"
                    >
                        Kelola alamat
                    </a>
                @else
                    <p class="mt-3 text-sm text-blue-900/70 dark:text-zinc-400">Anda belum menyimpan alamat pengiriman.</p>
                    <a
                        href="{{ route('account.addresses') }}"
                        wire:navigate
                        class="mt-4 inline-flex items-center rounded-full bg-blue-700 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-800"
                    >
                        Tambah alamat
                    </a>
                @endif
            </x-admin.panel>
        </div>
    </div>
</div>