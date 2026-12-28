<?php

use App\Enums\ApprovalStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.seller')] #[Title('Toko Saya')] class extends Component {
    #[Computed]
    public function profile(): SellerProfile
    {
        return SellerProfile::query()->where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Penjualan dihitung dari pesanan yang sudah Selesai (diterima pembeli).
     * "Bulan ini" menurut WIB dan tanggal pesanan dibuat. Komisi hanya ada pada
     * pesanan yang selesai setelah komisi diberlakukan.
     *
     * @return array{pending: int, processing: int, salesMonth: int, salesTotal: int, commissionMonth: int, commissionTotal: int}
     */
    #[Computed]
    public function sales(): array
    {
        $id = $this->profile->id;
        $monthStart = now()->startOfMonth();

        $completed = fn () => Order::query()
            ->where('seller_profile_id', $id)
            ->where('status', OrderStatus::Completed->value);

        return [
            'pending' => Order::query()->where('seller_profile_id', $id)->where('status', OrderStatus::Pending->value)->count(),
            'processing' => Order::query()->where('seller_profile_id', $id)->where('status', OrderStatus::Processing->value)->count(),
            'salesMonth' => (int) $completed()->where('created_at', '>=', $monthStart)->sum('total_amount'),
            'salesTotal' => (int) $completed()->sum('total_amount'),
            'commissionMonth' => (int) $completed()->where('created_at', '>=', $monthStart)->sum('commission_amount'),
            'commissionTotal' => (int) $completed()->sum('commission_amount'),
        ];
    }

    /**
     * @return array{approved: int, pending: int, rejected: int, lowStock: int}
     */
    #[Computed]
    public function products(): array
    {
        $id = $this->profile->id;

        $byStatus = Product::query()
            ->where('seller_profile_id', $id)
            ->toBase()
            ->selectRaw('approval_status, count(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        return [
            'approved' => (int) ($byStatus[ApprovalStatus::Approved->value] ?? 0),
            'pending' => (int) ($byStatus[ApprovalStatus::Pending->value] ?? 0),
            'rejected' => (int) ($byStatus[ApprovalStatus::Rejected->value] ?? 0),
            'lowStock' => Product::query()
                ->where('seller_profile_id', $id)
                ->where('approval_status', ApprovalStatus::Approved->value)
                ->where('is_active', true)
                ->lowStock()
                ->count(),
        ];
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function recentOrders(): Collection
    {
        return Order::query()
            ->where('seller_profile_id', $this->profile->id)
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }
}; ?>

<div class="space-y-6">
    @php($sales = $this->sales)
    @php($products = $this->products)
    @php($commissionRate = \App\Support\StoreSettings::commissionRate())

    @if ($commissionRate > 0)
        <div class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            Komisi toko saat ini {{ \App\Support\StoreSettings::formatPercent($commissionRate) }}% dari nilai tiap pesanan yang selesai (setelah voucher).
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a
            href="{{ route('seller.orders.index', ['status' => 'pending']) }}"
            wire:navigate
            @class([
                'rounded-2xl border bg-white p-5 transition hover:shadow-sm dark:bg-zinc-900',
                'border-amber-300 ring-2 ring-amber-100' => $sales['pending'] > 0,
                'border-blue-100 dark:border-zinc-700' => $sales['pending'] === 0,
            ])
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Menunggu konfirmasi</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $sales['pending'] }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">pesanan baru</div>
        </a>

        <a
            href="{{ route('seller.orders.index', ['status' => 'processing']) }}"
            wire:navigate
            class="rounded-2xl border border-blue-100 bg-white p-5 transition hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Siap dikirim</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $sales['processing'] }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">sedang diproses</div>
        </a>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Penjualan bulan ini</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($sales['salesMonth']) }}</div>
            @if ($sales['commissionMonth'] > 0)
                <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">
                    Diterima {{ \App\Support\Rupiah::format($sales['salesMonth'] - $sales['commissionMonth']) }}
                    (komisi {{ \App\Support\Rupiah::format($sales['commissionMonth']) }})
                </div>
            @else
                <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">pesanan selesai</div>
            @endif
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Total penjualan</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($sales['salesTotal']) }}</div>
            @if ($sales['commissionTotal'] > 0)
                <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">
                    Diterima {{ \App\Support\Rupiah::format($sales['salesTotal'] - $sales['commissionTotal']) }}
                    (komisi {{ \App\Support\Rupiah::format($sales['commissionTotal']) }})
                </div>
            @else
                <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">pesanan selesai</div>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Pesanan terbaru --}}
            <x-admin.panel title="Pesanan Terbaru" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Nomor</th>
                                <th class="px-5 py-3 font-medium">Penerima</th>
                                <th class="px-5 py-3 font-medium">Total</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                            @forelse ($this->recentOrders as $order)
                                <tr wire:key="recent-{{ $order->id }}">
                                    <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                                    <td class="px-5 py-3">{{ $order->recipient_name }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                    <td class="px-5 py-3">
                                        <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                    </td>
                                    <td class="px-5 py-3 text-end">
                                        <flux:button size="sm" :href="route('seller.orders.show', $order)" wire:navigate>Detail</flux:button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Belum ada pesanan masuk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->recentOrders->isNotEmpty())
                    <div class="border-t border-blue-100 px-5 py-3 dark:border-zinc-700">
                        <a href="{{ route('seller.orders.index') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Lihat semua pesanan &rarr;</a>
                    </div>
                @endif
            </x-admin.panel>
        </div>

        <div class="space-y-6">
            {{-- Produk --}}
            <x-admin.panel title="Produk">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Tampil di toko</dt>
                        <dd class="font-semibold text-blue-950 dark:text-white">{{ $products['approved'] }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Menunggu persetujuan</dt>
                        <dd class="font-semibold {{ $products['pending'] > 0 ? 'text-amber-600' : 'text-blue-950 dark:text-white' }}">{{ $products['pending'] }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Ditolak</dt>
                        <dd class="font-semibold {{ $products['rejected'] > 0 ? 'text-red-600' : 'text-blue-950 dark:text-white' }}">{{ $products['rejected'] }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Stok menipis</dt>
                        <dd class="font-semibold {{ $products['lowStock'] > 0 ? 'text-amber-600' : 'text-blue-950 dark:text-white' }}">{{ $products['lowStock'] }}</dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-2">
                    <flux:button size="sm" variant="primary" icon="plus" :href="route('seller.products.create')" wire:navigate>Tambah Produk</flux:button>
                    <flux:button size="sm" :href="route('seller.products.index')" wire:navigate>Kelola</flux:button>
                </div>
            </x-admin.panel>

            {{-- Profil toko --}}
            <x-admin.panel :title="$this->profile->store_name" description="Profil tokomu.">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-blue-900/60 dark:text-zinc-400">Status</dt>
                        <dd class="mt-1"><flux:badge :color="$this->profile->status->color()">{{ $this->profile->status->label() }}</flux:badge></dd>
                    </div>
                    <div>
                        <dt class="text-blue-900/60 dark:text-zinc-400">Telepon</dt>
                        <dd class="text-blue-950 dark:text-white">{{ $this->profile->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-blue-900/60 dark:text-zinc-400">Deskripsi</dt>
                        <dd class="whitespace-pre-line text-blue-950 dark:text-white">{{ $this->profile->description }}</dd>
                    </div>
                </dl>
            </x-admin.panel>
        </div>
    </div>
</div>