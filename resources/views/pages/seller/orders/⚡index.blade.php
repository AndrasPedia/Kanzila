<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.seller')] #[Title('Pesanan Masuk')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function profile(): SellerProfile
    {
        return SellerProfile::query()->where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Semua query di halaman ini dibatasi ke pesanan milik toko ini.
     *
     * @return Builder<Order>
     */
    private function ownOrders(): Builder
    {
        return Order::query()->where('seller_profile_id', $this->profile->id);
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $keyword = trim($this->search);
        $status = OrderStatus::tryFrom($this->status);

        return $this->ownOrders()
            ->withSum('items as quantity_total', 'quantity')
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('order_number', 'like', '%'.$keyword.'%')
                        ->orWhere('recipient_name', 'like', '%'.$keyword.'%');
                });
            })
            ->latest('id')
            ->paginate(10);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        return $this->ownOrders()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}; ?>

<section class="w-full">
    {{-- Bar cari: menempel di bawah header biru saat halaman digulir di HP --}}
    <div class="sticky top-[4.5rem] z-[4] mb-4 flex items-center gap-3 rounded-xl border border-blue-100 bg-white p-3 shadow-sm lg:static lg:shadow-none dark:border-zinc-700 dark:bg-zinc-900">
        <div class="min-w-0 flex-1 sm:max-w-80 sm:flex-none">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari nomor pesanan atau nama penerima..."
            />
        </div>

        <flux:text class="shrink-0 sm:ms-auto">{{ $this->orders->total() }} pesanan</flux:text>
    </div>

    <x-admin.panel flush>
        <div class="flex gap-2 overflow-x-auto whitespace-nowrap border-b border-blue-100 p-4 lg:flex-wrap dark:border-zinc-700">
            <button
                type="button"
                wire:click="$set('status', '')"
                @class([
                    'rounded-full px-3 py-1.5 text-sm font-medium transition',
                    'bg-blue-700 text-white' => $status === '',
                    'bg-blue-50 text-blue-900 hover:bg-blue-100' => $status !== '',
                ])
            >
                Semua ({{ array_sum($this->counts) }})
            </button>

            @foreach (\App\Enums\OrderStatus::cases() as $case)
                <button
                    type="button"
                    wire:click="$set('status', '{{ $case->value }}')"
                    wire:key="tab-{{ $case->value }}"
                    @class([
                        'rounded-full px-3 py-1.5 text-sm font-medium transition',
                        'bg-blue-700 text-white' => $status === $case->value,
                        'bg-blue-50 text-blue-900 hover:bg-blue-100' => $status !== $case->value,
                    ])
                >
                    {{ $case->label() }} ({{ $this->counts[$case->value] ?? 0 }})
                </button>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nomor</th>
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                        <th class="px-5 py-3 font-medium">Penerima</th>
                        <th class="px-5 py-3 font-medium">Barang</th>
                        <th class="px-5 py-3 font-medium">Total</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">{{ $order->recipient_name }}</td>
                            <td class="px-5 py-3">{{ (int) $order->quantity_total }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end">
                                    <flux:button size="sm" :href="route('seller.orders.show', $order)" wire:navigate>Detail</flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-zinc-500">Belum ada pesanan masuk.</td>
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