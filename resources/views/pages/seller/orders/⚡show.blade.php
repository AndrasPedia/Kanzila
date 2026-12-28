<?php

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.seller')] #[Title('Detail Pesanan')] class extends Component {
    #[Locked]
    public int $orderId;

    public function mount(Order $order): void
    {
        $profile = SellerProfile::query()->where('user_id', Auth::id())->firstOrFail();

        // Pesanan toko lain diperlakukan seolah tidak ada.
        abort_unless($order->seller_profile_id === $profile->id, 404);

        $this->orderId = $order->id;
    }

    #[Computed]
    public function order(): Order
    {
        $profile = SellerProfile::query()->where('user_id', Auth::id())->firstOrFail();

        return Order::query()
            ->where('seller_profile_id', $profile->id)
            ->with(['items', 'statusHistories'])
            ->findOrFail($this->orderId);
    }

    /**
     * Langkah berikutnya yang boleh dilakukan penjual; pembatalan dan "selesai" tidak termasuk.
     */
    #[Computed]
    public function nextStatus(): ?OrderStatus
    {
        return match ($this->order->status) {
            OrderStatus::Pending => OrderStatus::Processing,
            OrderStatus::Processing => OrderStatus::Shipped,
            default => null,
        };
    }

    public function advance(string $to): void
    {
        // Akses penjual dicek ulang di sini, karena halaman bisa terbuka lebih lama dari status penjualnya.
        abort_unless(Auth::user()?->isSeller(), 403);

        $current = $this->order->status;
        $target = OrderStatus::tryFrom($to);

        if ($target === null || $target !== $this->nextStatus) {
            Flux::toast(variant: 'danger', text: 'Perubahan status tidak diizinkan.');

            return;
        }

        try {
            app(UpdateOrderStatus::class)->handle($this->order, $target, $current);
        } catch (\InvalidArgumentException $e) {
            unset($this->order, $this->nextStatus);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->order, $this->nextStatus);

        Flux::toast(variant: 'success', text: 'Status pesanan menjadi '.$target->label().'.');
    }
}; ?>

<section class="w-full space-y-6">
    @php($order = $this->order)

    <a href="{{ route('seller.orders.index') }}" wire:navigate class="inline-block text-sm font-medium text-blue-700 hover:underline">&larr; Kembali ke pesanan masuk</a>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-admin.panel :title="$order->order_number">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Tanggal</dt>
                        <dd class="text-blue-950 dark:text-white">{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Status</dt>
                        <dd><flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge></dd>
                    </div>
                </dl>

                @if ($this->nextStatus)
                    <div class="mt-5 border-t border-blue-100 pt-5 dark:border-zinc-700">
                        <flux:button
                            variant="primary"
                            wire:click="advance('{{ $this->nextStatus->value }}')"
                            wire:loading.attr="disabled"
                            wire:target="advance"
                        >
                            {{ $this->nextStatus === \App\Enums\OrderStatus::Processing ? 'Konfirmasi dan proses pesanan' : 'Tandai sudah dikirim' }}
                        </flux:button>
                    </div>
                @endif
            </x-admin.panel>

            <x-admin.panel title="Barang Dipesan" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Produk</th>
                                <th class="px-5 py-3 font-medium">Harga</th>
                                <th class="px-5 py-3 font-medium">Jumlah</th>
                                <th class="px-5 py-3 font-medium text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                            @foreach ($order->items as $item)
                                <tr wire:key="item-{{ $item->id }}">
                                    <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $item->product_name }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($item->price) }}</td>
                                    <td class="px-5 py-3">{{ $item->quantity }}</td>
                                    <td class="px-5 py-3 text-end whitespace-nowrap">{{ \App\Support\Rupiah::format($item->subtotal()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-blue-100 text-sm dark:border-zinc-700">
                            <tr>
                                <td colspan="3" class="px-5 py-2 text-end text-blue-900/70 dark:text-zinc-400">Subtotal</td>
                                <td class="px-5 py-2 text-end whitespace-nowrap">{{ \App\Support\Rupiah::format($order->subtotal()) }}</td>
                            </tr>
                            @if ($order->discount_amount > 0)
                                <tr>
                                    <td colspan="3" class="px-5 py-2 text-end text-blue-900/70 dark:text-zinc-400">Voucher {{ $order->voucher_code }}</td>
                                    <td class="px-5 py-2 text-end whitespace-nowrap text-green-600">-{{ \App\Support\Rupiah::format($order->discount_amount) }}</td>
                                </tr>
                            @endif
                            @if ($order->referral_discount > 0)
                                <tr>
                                    <td colspan="3" class="px-5 py-2 text-end text-blue-900/70 dark:text-zinc-400">Kode referral {{ $order->referral_code }}</td>
                                    <td class="px-5 py-2 text-end whitespace-nowrap text-green-600">-{{ \App\Support\Rupiah::format($order->referral_discount) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3" class="px-5 py-3 text-end font-semibold text-blue-950 dark:text-white">Total</td>
                                <td class="px-5 py-3 text-end whitespace-nowrap font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                            </tr>
                            @if ($order->commission_amount !== null)
                                <tr>
                                    <td colspan="3" class="px-5 py-2 text-end text-blue-900/70 dark:text-zinc-400">Komisi toko ({{ $order->commissionLabel() }}%)</td>
                                    <td class="px-5 py-2 text-end whitespace-nowrap text-red-600">-{{ \App\Support\Rupiah::format($order->commission_amount) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="px-5 py-3 text-end font-semibold text-blue-950 dark:text-white">Diterima penjual</td>
                                    <td class="px-5 py-3 text-end whitespace-nowrap font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format((int) $order->sellerNet()) }}</td>
                                </tr>
                            @endif
                        </tfoot>
                    </table>
                </div>
            </x-admin.panel>
        </div>

        <div class="space-y-6">
            <x-admin.panel title="Data Pengiriman">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-blue-900/70 dark:text-zinc-400">Penerima</dt>
                        <dd class="font-medium text-blue-950 dark:text-white">{{ $order->recipient_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-blue-900/70 dark:text-zinc-400">Telepon</dt>
                        <dd class="font-medium text-blue-950 dark:text-white">{{ $order->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-blue-900/70 dark:text-zinc-400">Alamat</dt>
                        <dd class="text-blue-950 dark:text-white">
                            {{ $order->shipping_address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
                        </dd>
                    </div>
                    @if ($order->notes)
                        <div>
                            <dt class="text-blue-900/70 dark:text-zinc-400">Catatan pembeli</dt>
                            <dd class="text-blue-950 dark:text-white">{{ $order->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-admin.panel>

            <x-admin.panel title="Riwayat Status">
                <ul class="space-y-3 text-sm">
                    @foreach ($order->statusHistories as $history)
                        @php($historyStatus = $history->status instanceof \App\Enums\OrderStatus ? $history->status : \App\Enums\OrderStatus::tryFrom((string) $history->status))

                        <li wire:key="history-{{ $history->id }}">
                            <div class="font-medium text-blue-950 dark:text-white">{{ $historyStatus?->label() }}</div>
                            @if ($history->note)
                                <div class="text-blue-900/70 dark:text-zinc-400">{{ $history->note }}</div>
                            @endif
                            <div class="text-xs text-blue-900/50 dark:text-zinc-500">{{ $history->created_at->format('d/m/Y H:i') }}</div>
                        </li>
                    @endforeach
                </ul>
            </x-admin.panel>
        </div>
    </div>
</section>
