<?php

use App\Models\Order;
use App\Models\SellerProfile;
use App\Support\Rupiah;
use App\Support\StoreSettings;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Komisi')] class extends Component {
    use WithPagination;

    /** Filter daftar pesanan ke satu toko. */
    #[Url]
    public ?int $store = null;

    public function filterStore(?int $id): void
    {
        $this->store = $id;
        $this->resetPage();
    }

    /**
     * Komisi per toko, dari pesanan yang sudah selesai (komisi sudah ditetapkan).
     *
     * @return list<array{id: int, name: string, orders: int, sales: int, commission: int}>
     */
    #[Computed]
    public function stores(): array
    {
        $rows = Order::query()
            ->toBase()
            ->whereNotNull('seller_profile_id')
            ->whereNotNull('commission_amount')
            ->selectRaw('seller_profile_id, count(*) as orders, sum(total_amount) as sales, sum(commission_amount) as commission')
            ->groupBy('seller_profile_id')
            ->orderByDesc('commission')
            ->get();

        $names = SellerProfile::query()
            ->whereIn('id', $rows->pluck('seller_profile_id'))
            ->pluck('store_name', 'id');

        return $rows->map(fn ($row): array => [
            'id' => (int) $row->seller_profile_id,
            'name' => (string) ($names[$row->seller_profile_id] ?? 'Toko dihapus'),
            'orders' => (int) $row->orders,
            'sales' => (int) $row->sales,
            'commission' => (int) $row->commission,
        ])->all();
    }

    #[Computed]
    public function totalCommission(): int
    {
        return array_sum(array_column($this->stores, 'commission'));
    }

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return Order::query()
            ->with('seller')
            ->whereNotNull('seller_profile_id')
            ->whereNotNull('commission_amount')
            ->when($this->store, fn ($query, $id) => $query->where('seller_profile_id', $id))
            ->latest('id')
            ->paginate(10);
    }
}; ?>

<section class="w-full space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Total komisi diterima</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ Rupiah::format($this->totalCommission) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">dari pesanan penjual yang selesai</div>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Toko yang memberi komisi</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ count($this->stores) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">toko dengan pesanan selesai</div>
        </div>

        <a
            href="{{ route('admin.store') }}"
            wire:navigate
            class="rounded-2xl border border-blue-100 bg-white p-5 transition hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Persentase komisi saat ini</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ StoreSettings::formatPercent(StoreSettings::commissionRate()) }}%</div>
            <div class="mt-1 text-xs text-blue-700">Ubah di Pengaturan Toko &rarr;</div>
        </a>
    </div>

    {{-- Per toko --}}
    <x-admin.panel title="Komisi per toko" flush>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Toko</th>
                        <th class="px-5 py-3 font-medium">Pesanan selesai</th>
                        <th class="px-5 py-3 font-medium">Penjualan</th>
                        <th class="px-5 py-3 font-medium">Komisi</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->stores as $row)
                        <tr wire:key="store-{{ $row['id'] }}" @class(['bg-blue-50/60 dark:bg-zinc-800' => $store === $row['id']])>
                            <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $row['name'] }}</td>
                            <td class="px-5 py-3">{{ $row['orders'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ Rupiah::format($row['sales']) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap font-semibold text-green-600">{{ Rupiah::format($row['commission']) }}</td>
                            <td class="px-5 py-3 text-end">
                                <flux:button size="sm" icon="eye" wire:click="filterStore({{ $row['id'] }})" title="Lihat pesanan" aria-label="Lihat pesanan" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Belum ada komisi. Komisi tercatat saat pesanan penjual selesai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.panel>

    {{-- Per pesanan --}}
    <x-admin.panel title="Pesanan berkomisi" flush>
        @if ($store !== null)
            <div class="flex items-center justify-between border-b border-blue-100 px-5 py-3 text-sm dark:border-zinc-700">
                <span class="text-blue-900/70 dark:text-zinc-400">Menampilkan satu toko saja.</span>
                <flux:button size="sm" variant="ghost" wire:click="filterStore(null)">Tampilkan semua</flux:button>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 font-medium">Toko</th>
                        <th class="px-5 py-3 font-medium">Total</th>
                        <th class="px-5 py-3 font-medium">Persen</th>
                        <th class="px-5 py-3 font-medium text-end">Komisi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                            <td class="px-5 py-3">{{ $order->seller?->store_name ?? '-' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ Rupiah::format($order->total_amount) }}</td>
                            <td class="px-5 py-3">{{ StoreSettings::formatPercent((float) $order->commission_rate) }}%</td>
                            <td class="px-5 py-3 text-end font-semibold text-green-600">{{ Rupiah::format((int) $order->commission_amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Tidak ada pesanan berkomisi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->orders->hasPages())
            <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                {{ $this->orders->links() }}
            </div>
        @endif
    </x-admin.panel>
</section>