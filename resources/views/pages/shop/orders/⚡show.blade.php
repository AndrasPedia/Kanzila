<?php

use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Services\ReviewService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Lacak Pesanan')] class extends Component {
    #[Locked]
    public int $orderId;

    /** Produk yang sedang diulas di modal. */
    #[Locked]
    public ?int $reviewProductId = null;

    public int $rating = 0;

    public string $comment = '';

    public function mount(Order $order): void
    {
        // Pesanan milik orang lain diperlakukan seolah tidak ada.
        abort_unless($order->user_id === Auth::id(), 404);

        $this->orderId = $order->id;
    }

    #[Computed]
    public function order(): Order
    {
        return Order::query()
            ->where('user_id', Auth::id())
            ->with(['items.product', 'statusHistories', 'seller'])
            ->findOrFail($this->orderId);
    }

    /**
     * Riwayat perjalanan, terbaru lebih dulu.
     *
     * @return array<int, array{at: \Carbon\CarbonInterface|null, text: string}>
     */
    #[Computed]
    public function timeline(): array
    {
        $histories = $this->order->statusHistories;

        if ($histories->isEmpty()) {
            return [['at' => $this->order->created_at, 'text' => OrderStatus::Pending->historyNote()]];
        }

        return $histories
            ->map(fn ($history) => [
                'at' => $history->created_at,
                'text' => $history->note ?? $history->status->historyNote(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function otherOrders(): Collection
    {
        return Order::query()
            ->where('user_id', Auth::id())
            ->where('id', '!=', $this->orderId)
            ->latest()
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }

    /**
     * Ulasan milik pelanggan untuk produk-produk di pesanan ini, dikunci per id produk.
     *
     * @return \Illuminate\Support\Collection<int, Review>
     */
    #[Computed]
    public function myReviews(): \Illuminate\Support\Collection
    {
        $productIds = $this->order->items->pluck('product_id')->filter()->all();

        return Review::query()
            ->where('user_id', Auth::id())
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');
    }

    #[Computed]
    public function reviewItem(): ?OrderItem
    {
        return $this->reviewProductId === null ? null : $this->reviewableItem($this->reviewProductId);
    }

    /**
     * Item pesanan yang boleh diulas: pesanan harus Selesai dan produknya masih ada.
     */
    private function reviewableItem(int $productId): ?OrderItem
    {
        if ($this->order->status !== OrderStatus::Completed) {
            return null;
        }

        return $this->order->items->first(
            fn (OrderItem $item) => $item->product_id === $productId && $item->product !== null
        );
    }

    public function openReview(int $productId): void
    {
        $this->resetErrorBag();

        if (! $this->reviewableItem($productId)) {
            Flux::toast(variant: 'danger', text: 'Produk ini belum bisa diulas.');

            return;
        }

        $this->reviewProductId = $productId;
        unset($this->reviewItem);

        $mine = $this->myReviews->get($productId);

        $this->rating = $mine?->rating ?? 0;
        $this->comment = $mine?->comment ?? '';

        Flux::modal('review')->show();
    }

    public function submitReview(): void
    {
        $productId = $this->reviewProductId;

        if ($productId === null || ! $this->reviewableItem($productId)) {
            Flux::toast(variant: 'danger', text: 'Produk ini belum bisa diulas.');

            return;
        }

        $this->validate(
            [
                'rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
                'rating.between' => 'Pilih rating 1 sampai 5 bintang.',
            ],
            ['comment' => 'ulasan'],
        );

        try {
            app(ReviewService::class)->submit(
                (int) Auth::id(),
                $productId,
                $this->rating,
                trim($this->comment) ?: null,
            );
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->myReviews);

        Flux::modal('review')->close();
        Flux::toast(variant: 'success', text: 'Terima kasih! Ulasanmu tersimpan.');
    }

    public function cancelOrder(): void
    {
        try {
            app(UpdateOrderStatus::class)->handle($this->order, OrderStatus::Cancelled, OrderStatus::Pending);
        } catch (\InvalidArgumentException $e) {
            Flux::modal('cancel-order')->close();
            Flux::toast(variant: 'danger', text: $e->getMessage());
            unset($this->order, $this->timeline);

            return;
        }

        unset($this->order, $this->timeline);

        Flux::modal('cancel-order')->close();
        Flux::toast(variant: 'success', text: 'Pesanan berhasil dibatalkan.');
    }

    public function confirmReceived(): void
    {
        try {
            app(UpdateOrderStatus::class)->handle(
                $this->order,
                OrderStatus::Completed,
                OrderStatus::Shipped,
                'Pesanan diterima oleh pelanggan',
            );
        } catch (\InvalidArgumentException $e) {
            Flux::modal('confirm-received')->close();
            Flux::toast(variant: 'danger', text: $e->getMessage());
            unset($this->order, $this->timeline);

            return;
        }

        unset($this->order, $this->timeline);

        Flux::modal('confirm-received')->close();
        Flux::toast(variant: 'success', text: 'Terima kasih! Pesanan ditandai selesai.');
    }
}; ?>

<div class="space-y-6">
    @php($order = $this->order)

    <p class="text-sm text-blue-900/70 dark:text-zinc-400">Pantau status dan posisi pesananmu.</p>

    {{-- Kartu pelacakan --}}
    <section class="rounded-2xl border border-blue-100 bg-white p-6 shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="text-xs text-blue-900/60 dark:text-zinc-400">Nomor pesanan</div>
                <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">{{ $order->order_number }}</h2>
                @if ($order->seller)
                    <div class="mt-1 text-sm text-blue-900/70 dark:text-zinc-400">Dijual oleh <span class="font-medium text-blue-950 dark:text-white">{{ $order->seller->store_name }}</span></div>
                @endif
                <div class="mt-1 text-sm text-blue-900/60 dark:text-zinc-400">Dibuat pada {{ $order->created_at->format('d/m/Y H:i') }}</div>
            </div>

            <flux:badge :color="$order->status->color()">{{ $order->status->label() }}</flux:badge>
        </div>

        @if ($order->status === \App\Enums\OrderStatus::Cancelled)
            <p class="mt-6 text-sm text-red-600 dark:text-red-400">Pesanan ini telah dibatalkan.</p>
        @else
            @php($steps = [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Processing, \App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::Completed])
            @php($current = array_search($order->status, $steps, true))
            @php($finished = $order->status === \App\Enums\OrderStatus::Completed)

            <ol class="mt-8 flex items-start">
                @foreach ($steps as $index => $step)
                    @php($done = $finished || $index < $current)
                    @php($isCurrent = ! $finished && $index === $current)

                    <li class="relative flex flex-1 flex-col items-center gap-2 text-center">
                        @if ($index > 0)
                            <span aria-hidden="true" class="absolute -left-1/2 top-4 h-0.5 w-full -translate-y-1/2 {{ $index <= $current ? 'bg-blue-700' : 'bg-blue-100 dark:bg-zinc-700' }}"></span>
                        @endif

                        <span @class([
                            'relative z-10 flex size-8 items-center justify-center rounded-full',
                            'bg-blue-700 text-white' => $done,
                            'bg-blue-700 ring-4 ring-blue-100 dark:ring-blue-900' => $isCurrent,
                            'border-2 border-blue-100 bg-white dark:border-zinc-600 dark:bg-zinc-900' => ! $done && ! $isCurrent,
                        ])>
                            @if ($done)
                                <flux:icon name="check" class="size-4" />
                            @elseif ($isCurrent)
                                <span class="size-2.5 rounded-full bg-white"></span>
                            @endif
                        </span>

                        <span class="text-xs {{ $done || $isCurrent ? 'font-medium text-blue-950 dark:text-white' : 'text-blue-900/50 dark:text-zinc-500' }}">
                            {{ $step->label() }}
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif

        <h3 class="mt-8 text-lg font-semibold text-blue-950 dark:text-white">Riwayat perjalanan</h3>

        <ol class="mt-4 space-y-5 border-s border-blue-100 ps-5 dark:border-zinc-700">
            @foreach ($this->timeline as $entry)
                <li class="relative" wire:key="timeline-{{ $loop->index }}">
                    <span class="absolute -start-[1.65rem] top-1.5 size-2.5 rounded-full {{ $loop->first ? 'bg-blue-700' : 'bg-blue-200 dark:bg-zinc-600' }}"></span>
                    <div class="text-xs text-blue-900/60 dark:text-zinc-400">{{ $entry['at']?->format('d/m/Y H:i') }}</div>
                    <div class="text-sm {{ $loop->first ? 'font-medium text-blue-950 dark:text-white' : 'text-blue-900/80 dark:text-zinc-300' }}">{{ $entry['text'] }}</div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Produk dipesan --}}
        <x-admin.panel title="Produk dipesan">
            <ul class="mt-4 space-y-4">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-3" wire:key="item-{{ $item->id }}">
                        <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 dark:bg-zinc-800">
                            @if ($item->product?->image_path)
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product_name }}" class="size-full object-cover">
                            @else
                                <flux:icon name="photo" class="size-6 text-blue-300" />
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="line-clamp-2 text-sm font-medium text-blue-950 dark:text-white">{{ $item->product_name }}</div>
                            <div class="text-xs text-blue-900/60 dark:text-zinc-400">{{ $item->quantity }} x {{ \App\Support\Rupiah::format($item->price) }}</div>
                        </div>

                        <div class="flex flex-col items-end gap-1">
                            <div class="whitespace-nowrap text-sm font-medium text-blue-950 dark:text-white">
                                {{ \App\Support\Rupiah::format($item->subtotal()) }}
                            </div>

                            @if ($order->status === \App\Enums\OrderStatus::Completed && $item->product)
                                @php($mine = $this->myReviews->get($item->product_id))

                                @if ($mine)
                                    <x-shop.stars :rating="$mine->rating" />
                                @endif

                                <button
                                    type="button"
                                    wire:click="openReview({{ $item->product_id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="openReview({{ $item->product_id }})"
                                    class="text-xs font-medium text-blue-700 hover:underline disabled:opacity-60"
                                >
                                    {{ $mine ? 'Ubah ulasan' : 'Beri ulasan' }}
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($order->discount_amount > 0 || $order->referral_discount > 0)
                <div class="mt-5 space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-blue-900/70 dark:text-zinc-400">Subtotal</span>
                        <span class="text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($order->subtotal()) }}</span>
                    </div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between">
                            <span class="text-blue-900/70 dark:text-zinc-400">Voucher {{ $order->voucher_code }}</span>
                            <span class="font-medium text-green-600">-{{ \App\Support\Rupiah::format($order->discount_amount) }}</span>
                        </div>
                    @endif
                    @if ($order->referral_discount > 0)
                        <div class="flex justify-between">
                            <span class="text-blue-900/70 dark:text-zinc-400">Kode referral {{ $order->referral_code }}</span>
                            <span class="font-medium text-green-600">-{{ \App\Support\Rupiah::format($order->referral_discount) }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="mt-5 flex items-baseline justify-between border-t border-blue-100 pt-4 dark:border-zinc-700">
                <span class="font-semibold text-blue-950 dark:text-white">Total</span>
                <span class="text-xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($order->total_amount) }}</span>
            </div>
        </x-admin.panel>

        {{-- Alamat pengiriman dan tindakan --}}
        <x-admin.panel title="Alamat pengiriman">
            <dl class="mt-3 space-y-3 text-sm">
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Penerima</dt>
                    <dd class="font-medium text-blue-950 dark:text-white">{{ $order->recipient_name }}</dd>
                </div>
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Telepon</dt>
                    <dd class="text-blue-950 dark:text-white">{{ $order->phone }}</dd>
                </div>
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Alamat</dt>
                    <dd class="text-blue-950 dark:text-white">
                        {{ $order->shipping_address }}<br>
                        {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
                    </dd>
                </div>
                @if ($order->notes)
                    <div>
                        <dt class="text-blue-900/60 dark:text-zinc-400">Catatan</dt>
                        <dd class="text-blue-950 dark:text-white">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-5 flex flex-wrap gap-3">
                @if ($order->status === \App\Enums\OrderStatus::Shipped)
                    <flux:modal.trigger name="confirm-received">
                        <button type="button" class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                            Pesanan diterima
                        </button>
                    </flux:modal.trigger>
                @endif

                <a
                    href="{{ route('chat', array_filter(['toko' => $this->order->seller?->slug])) }}"
                    wire:navigate
                    class="inline-flex items-center rounded-full border border-blue-950 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-50 dark:border-white dark:text-white dark:hover:bg-zinc-800"
                >
                    Butuh bantuan?
                </a>
            </div>

            @if ($order->status === \App\Enums\OrderStatus::Pending)
                <div class="mt-5 border-t border-blue-100 pt-4 dark:border-zinc-700">
                    <p class="text-sm text-blue-900/70 dark:text-zinc-400">Pesanan yang masih Pending dapat dibatalkan. Stok produk akan dikembalikan.</p>

                    <flux:modal.trigger name="cancel-order">
                        <flux:button variant="danger" class="mt-3">Batalkan Pesanan</flux:button>
                    </flux:modal.trigger>
                </div>
            @endif
        </x-admin.panel>
    </div>

    {{-- Ulasan toko: hanya muncul untuk pesanan Selesai dari toko penjual --}}
    <livewire:pages::shop.orders.store-review :order="$order" :key="'store-review-'.$order->id" />

    {{-- Pesanan lainnya --}}
    @if ($this->otherOrders->isNotEmpty())
        <x-admin.panel title="Pesanan lainnya" flush>
            <ul class="divide-y divide-blue-50 dark:divide-zinc-700">
                @foreach ($this->otherOrders as $other)
                    <li class="flex items-center justify-between gap-3 px-5 py-4" wire:key="other-{{ $other->id }}">
                        <div class="min-w-0">
                            <div class="font-medium text-blue-950 dark:text-white">{{ $other->order_number }}</div>
                            <div class="text-xs text-blue-900/60 dark:text-zinc-400">
                                {{ $other->created_at->format('d/m/Y') }} · {{ \App\Support\Rupiah::format($other->total_amount) }}
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <flux:badge :color="$other->status->color()" size="sm">{{ $other->status->label() }}</flux:badge>
                            <a href="{{ route('orders.show', $other) }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Lihat</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-admin.panel>
    @endif

    <a href="{{ route('orders.index') }}" wire:navigate class="inline-block text-sm font-medium text-blue-700 hover:underline">← Semua Pesanan</a>

    <flux:modal name="confirm-received" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Pesanan sudah diterima?</flux:heading>
                <flux:text class="mt-2">Pesanan <strong>{{ $order->order_number }}</strong> akan ditandai Selesai. Pastikan semua barang sudah kamu terima.</flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Belum</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" wire:click="confirmReceived" wire:loading.attr="disabled" wire:target="confirmReceived">
                    Ya, Sudah Diterima
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="cancel-order" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Batalkan pesanan?</flux:heading>
                <flux:text class="mt-2">Pesanan <strong>{{ $order->order_number }}</strong> akan dibatalkan dan tidak dapat diaktifkan kembali.</flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Kembali</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="cancelOrder" wire:loading.attr="disabled" wire:target="cancelOrder">
                    Ya, Batalkan
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal ulasan: hanya ada untuk pesanan Selesai --}}
    @if ($order->status === \App\Enums\OrderStatus::Completed)
        <flux:modal name="review" class="w-full max-w-md">
            <form wire:submit="submitReview" novalidate class="space-y-5">
                <div>
                    <flux:heading size="lg">Ulasan produk</flux:heading>
                    <flux:text class="mt-1">{{ $this->reviewItem?->product_name }}</flux:text>
                </div>

                <div>
                    <div class="flex items-center gap-1" role="group" aria-label="Pilih rating">
                        @foreach (range(1, 5) as $star)
                            <button
                                type="button"
                                wire:key="rate-{{ $star }}"
                                wire:click="$set('rating', {{ $star }})"
                                aria-label="{{ $star }} bintang"
                                aria-pressed="{{ $rating >= $star ? 'true' : 'false' }}"
                                class="rounded p-0.5 transition hover:scale-110"
                            >
                                <flux:icon
                                    name="star"
                                    variant="solid"
                                    class="size-9 {{ $rating >= $star ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}"
                                />
                            </button>
                        @endforeach
                    </div>

                    <flux:error name="rating" />
                </div>

                <div>
                    <flux:textarea wire:model="comment" rows="4" placeholder="Ceritakan pengalamanmu dengan produk ini (opsional)" />
                    <flux:error name="comment" />
                </div>

                <div class="flex gap-2">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button variant="ghost">Batal</flux:button>
                    </flux:modal.close>

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitReview">
                        Kirim ulasan
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>