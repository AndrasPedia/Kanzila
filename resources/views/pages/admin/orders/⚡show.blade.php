<?php

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('Detail Pesanan')] class extends Component {
    #[Locked]
    public int $orderId;

    public string $newStatus = '';

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
    }

    #[Computed]
    public function order(): Order
    {
        return Order::with(['user', 'seller', 'items', 'statusHistories'])->findOrFail($this->orderId);
    }

    public function updateStatus(): void
    {
        $this->validate([
            'newStatus' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        try {
            app(UpdateOrderStatus::class)->handle($this->order, OrderStatus::from($this->newStatus));
        } catch (\InvalidArgumentException $e) {
            $this->addError('newStatus', $e->getMessage());

            return;
        }

        unset($this->order);
        $this->newStatus = '';

        Flux::toast(variant: 'success', text: 'Status pesanan berhasil diperbarui.');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="lg">{{ $this->order->order_number }}</flux:heading>
            <flux:text>Dibuat pada {{ $this->order->created_at->format('d/m/Y H:i') }}</flux:text>
        </div>

        <div class="flex items-center gap-3">
            <flux:badge :color="$this->order->status->color()">{{ $this->order->status->label() }}</flux:badge>
            <flux:button icon="arrow-left" :href="route('admin.orders.index')" wire:navigate>Kembali</flux:button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-admin.panel title="Item Pesanan" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Produk</th>
                                <th class="px-5 py-3 font-medium">Harga</th>
                                <th class="px-5 py-3 font-medium">Jumlah</th>
                                <th class="px-5 py-3 font-medium text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @foreach ($this->order->items as $item)
                                <tr wire:key="item-{{ $item->id }}">
                                    <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">{{ $item->product_name }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($item->price) }}</td>
                                    <td class="px-5 py-3">{{ $item->quantity }}</td>
                                    <td class="px-5 py-3 text-end whitespace-nowrap">{{ \App\Support\Rupiah::format($item->subtotal()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-zinc-200 dark:border-zinc-700">
                            @if ($this->order->discount_amount > 0 || $this->order->referral_discount > 0)
                                <tr>
                                    <td colspan="3" class="px-5 py-2 text-end text-zinc-500">Subtotal</td>
                                    <td class="px-5 py-2 text-end whitespace-nowrap">{{ \App\Support\Rupiah::format($this->order->subtotal()) }}</td>
                                </tr>
                                @if ($this->order->discount_amount > 0)
                                    <tr>
                                        <td colspan="3" class="px-5 py-2 text-end text-zinc-500">Voucher {{ $this->order->voucher_code }}</td>
                                        <td class="px-5 py-2 text-end font-medium whitespace-nowrap text-green-600">-{{ \App\Support\Rupiah::format($this->order->discount_amount) }}</td>
                                    </tr>
                                @endif
                                @if ($this->order->referral_discount > 0)
                                    <tr>
                                        <td colspan="3" class="px-5 py-2 text-end text-zinc-500">Kode referral {{ $this->order->referral_code }}</td>
                                        <td class="px-5 py-2 text-end font-medium whitespace-nowrap text-green-600">-{{ \App\Support\Rupiah::format($this->order->referral_discount) }}</td>
                                    </tr>
                                @endif
                            @endif
                            <tr>
                                <td colspan="3" class="px-5 py-3 text-end font-medium">Total</td>
                                <td class="px-5 py-3 text-end text-base font-semibold whitespace-nowrap text-zinc-900 dark:text-white">
                                    {{ \App\Support\Rupiah::format($this->order->total_amount) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-admin.panel>
        </div>

        <div class="space-y-6">
            <x-admin.panel title="Perbarui Status">
                @php($next = $this->order->status->allowedTransitions())

                @if ($next === [])
                    <flux:text>Pesanan ini sudah berstatus akhir, sehingga statusnya tidak dapat diubah lagi.</flux:text>
                @else
                    <form wire:submit="updateStatus" class="space-y-4" novalidate>
                        <flux:field>
                            <flux:label>Status baru</flux:label>
                            <x-admin.select wire:model.live="newStatus">
                                <option value="">Pilih status</option>
                                @foreach ($next as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </x-admin.select>
                            <flux:error name="newStatus" />
                        </flux:field>

                        @if ($newStatus === \App\Enums\OrderStatus::Cancelled->value)
                            <flux:text class="text-sm text-amber-600 dark:text-amber-400">
                                Stok produk pada pesanan ini akan dikembalikan.
                            </flux:text>
                        @endif

                        <flux:button type="submit" variant="primary" class="w-full" wire:loading.attr="disabled" wire:target="updateStatus">
                            Perbarui Status
                        </flux:button>
                    </form>
                @endif
            </x-admin.panel>

            <x-admin.panel title="Riwayat Status">
                <ol class="space-y-3 text-sm">
                    @forelse ($this->order->statusHistories as $history)
                        <li wire:key="history-{{ $history->id }}">
                            <div class="text-zinc-500">{{ $history->created_at?->format('d/m/Y H:i') }}</div>
                            <div class="text-zinc-900 dark:text-white">{{ $history->note ?? $history->status->historyNote() }}</div>
                        </li>
                    @empty
                        <li class="text-zinc-500">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </x-admin.panel>

            <x-admin.panel title="Penjual">
                <div class="text-sm">
                    <div class="font-medium text-zinc-900 dark:text-white">{{ $this->order->seller?->store_name ?? 'Toko (dikelola admin)' }}</div>
                    @if ($this->order->seller)
                        <div class="text-zinc-500">{{ $this->order->seller->phone }}</div>
                    @endif
                </div>
            </x-admin.panel>

            <x-admin.panel title="Pelanggan">
                <div class="text-sm">
                    <div class="font-medium text-zinc-900 dark:text-white">{{ $this->order->user->name }}</div>
                    <div class="text-zinc-500">{{ $this->order->user->email }}</div>
                </div>
            </x-admin.panel>

            <x-admin.panel title="Pengiriman">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-zinc-500">Penerima</dt>
                        <dd class="font-medium text-zinc-900 dark:text-white">{{ $this->order->recipient_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Telepon</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $this->order->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Alamat</dt>
                        <dd class="text-zinc-900 dark:text-white">
                            {{ $this->order->shipping_address }}<br>
                            {{ $this->order->city }}, {{ $this->order->province }} {{ $this->order->postal_code }}
                        </dd>
                    </div>
                    @if ($this->order->notes)
                        <div>
                            <dt class="text-zinc-500">Catatan</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $this->order->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-admin.panel>
        </div>
    </div>
</section>