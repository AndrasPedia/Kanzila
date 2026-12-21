<?php

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.checkout')] #[Title('Pesanan berhasil dibuat')] class extends Component {
    #[Locked]
    public int $orderId;

    public function mount(Order $order): void
    {
        // Pesanan milik orang lain diperlakukan seolah tidak ada.
        abort_unless($order->user_id === Auth::id(), 404);

        $this->orderId = $order->id;
    }

    /**
     * Semua pesanan dari checkout yang sama (satu per toko).
     *
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        $order = Order::query()
            ->where('user_id', Auth::id())
            ->findOrFail($this->orderId);

        return Order::query()
            ->where('user_id', Auth::id())
            ->when(
                $order->checkout_ref !== null,
                fn ($query) => $query->where('checkout_ref', $order->checkout_ref),
                fn ($query) => $query->whereKey($order->id),
            )
            ->with(['items', 'seller'])
            ->orderBy('id')
            ->get();
    }
}; ?>

<div class="mx-auto max-w-2xl text-center">
    @php($orders = $this->orders)
    @php($multiple = $orders->count() > 1)

    <div class="mx-auto flex size-20 items-center justify-center rounded-full bg-blue-700 text-white">
        <flux:icon name="check" class="size-10" />
    </div>

    <h1 class="mt-8 text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">Pesanan berhasil dibuat</h1>

    <p class="mx-auto mt-4 max-w-md text-blue-900/70 dark:text-zinc-400">
        Terima kasih, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}.
        Pesananmu sudah kami terima dan sedang menunggu konfirmasi toko.
    </p>

    @if ($multiple)
        <p class="mx-auto mt-3 max-w-md rounded-xl bg-blue-50 px-4 py-2 text-sm text-blue-900/80 dark:bg-zinc-800 dark:text-zinc-300">
            Barangmu berasal dari {{ $orders->count() }} toko, jadi dibuat {{ $orders->count() }} pesanan terpisah.
            Tiap toko mengirim pesanannya sendiri.
        </p>
    @endif

    @foreach ($orders as $order)
        <div class="mt-8 rounded-3xl bg-blue-50 p-6 text-left sm:p-8 dark:bg-zinc-800" wire:key="order-{{ $order->id }}">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-blue-900/70 dark:text-zinc-400">Nomor pesanan</dt>
                    <dd class="font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</dd>
                </div>
                @if ($order->seller)
                    <div class="flex justify-between gap-4">
                        <dt class="text-blue-900/70 dark:text-zinc-400">Toko</dt>
                        <dd class="font-medium text-blue-950 dark:text-white">{{ $order->seller->store_name }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <dt class="text-blue-900/70 dark:text-zinc-400">Tanggal</dt>
                    <dd class="text-blue-950 dark:text-white">{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-blue-900/70 dark:text-zinc-400">Status</dt>
                    <dd><flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-blue-900/70 dark:text-zinc-400">Jumlah barang</dt>
                    <dd class="text-blue-950 dark:text-white">{{ $order->items->sum('quantity') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="shrink-0 text-blue-900/70 dark:text-zinc-400">Alamat pengiriman</dt>
                    <dd class="text-end text-blue-950 dark:text-white">
                        {{ $order->recipient_name }}, {{ $order->shipping_address }},
                        {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
                    </dd>
                </div>
            </dl>

            <div class="mt-5 flex items-baseline justify-between border-t border-blue-200/70 pt-5 dark:border-zinc-600">
                <span class="text-lg font-semibold text-blue-950 dark:text-white">Total</span>
                <span class="text-3xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($order->total_amount) }}</span>
            </div>

            @if ($multiple)
                <a href="{{ route('orders.show', $order) }}" wire:navigate class="mt-4 inline-block text-sm font-medium text-blue-700 hover:underline">
                    Lacak pesanan ini &rarr;
                </a>
            @endif
        </div>
    @endforeach

    @if ($multiple)
        <div class="mt-4 flex items-baseline justify-between rounded-2xl border border-blue-100 px-6 py-4 dark:border-zinc-700">
            <span class="font-semibold text-blue-950 dark:text-white">Total semua pesanan</span>
            <span class="text-xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($orders->sum('total_amount')) }}</span>
        </div>
    @endif

    <div class="mt-6 rounded-2xl border border-blue-100 p-5 text-left dark:border-zinc-700">
        <h2 class="text-lg font-semibold text-blue-950 dark:text-white">Langkah berikutnya</h2>
        <p class="mt-1 text-sm text-blue-900/70 dark:text-zinc-400">
            Pesananmu berstatus Pending. Toko akan mengonfirmasi pembayaran dan pengiriman.
            Pantau perkembangannya lewat tombol Lacak pesanan.
        </p>
    </div>

    <div class="mt-8 flex flex-wrap justify-center gap-3">
        @if ($multiple)
            <a
                href="{{ route('orders.index') }}"
                wire:navigate
                class="inline-flex items-center rounded-full bg-blue-700 px-7 py-3 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Lihat semua pesanan
            </a>
        @else
            <a
                href="{{ route('orders.show', $orders->first()) }}"
                wire:navigate
                class="inline-flex items-center rounded-full bg-blue-700 px-7 py-3 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Lacak pesanan
            </a>
        @endif

        <a
            href="{{ route('products') }}"
            wire:navigate
            class="inline-flex items-center rounded-full border border-blue-950 px-7 py-3 text-sm font-semibold text-blue-950 transition hover:bg-blue-50 dark:border-white dark:text-white dark:hover:bg-zinc-800"
        >
            Lanjut belanja
        </a>
    </div>
</div>