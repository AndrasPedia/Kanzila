<?php

use App\Services\CartService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Keranjang')] class extends Component {
    #[Computed]
    public function items(): Collection
    {
        return app(CartService::class)->items(Auth::user());
    }

    #[Computed]
    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    #[Computed]
    public function total(): int
    {
        return (int) $this->items->sum(fn ($item) => $item->subtotal());
    }

    #[Computed]
    public function hasProblem(): bool
    {
        return $this->items->contains(fn ($item) => $item->problem() !== null);
    }

    public function increment(int $itemId): void
    {
        $this->change($itemId, 1);
    }

    public function decrement(int $itemId): void
    {
        $this->change($itemId, -1);
    }

    public function remove(int $itemId): void
    {
        $this->apply(fn (CartService $cart) => $cart->remove(Auth::user(), $itemId));

        Flux::toast(variant: 'success', text: 'Produk dihapus dari keranjang.');
    }

    private function change(int $itemId, int $delta): void
    {
        $item = $this->items->firstWhere('id', $itemId);

        if (! $item) {
            Flux::toast(variant: 'danger', text: 'Item tidak ditemukan di keranjang.');
            unset($this->items);

            return;
        }

        $this->apply(fn (CartService $cart) => $cart->setQuantity(Auth::user(), $itemId, $item->quantity + $delta));
    }

    private function apply(\Closure $action): void
    {
        try {
            $action(app(CartService::class));
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
        } catch (ModelNotFoundException) {
            Flux::toast(variant: 'danger', text: 'Item tidak ditemukan di keranjang.');
        }

        unset($this->items, $this->itemCount, $this->total, $this->hasProblem);

        $this->dispatch('cart-updated');
    }
}; ?>

<div class="space-y-6">
    @if ($this->items->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="shopping-cart" class="mx-auto size-10 text-zinc-400" />
            <p class="mt-3 font-medium text-zinc-900 dark:text-white">Keranjang Anda masih kosong</p>
            <p class="mt-1 text-sm text-zinc-500">Yuk, pilih produk yang Anda suka.</p>
            <flux:button variant="primary" class="mt-4" :href="route('products')" wire:navigate>Mulai Belanja</flux:button>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                @foreach ($this->items as $item)
                    @php($problem = $item->problem())
                    @php($available = $item->product && ! $item->product->trashed() && $item->product->isAvailable())

                    <div
                        wire:key="item-{{ $item->id }}"
                        class="flex gap-4 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900"
                    >
                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 sm:size-24 dark:bg-zinc-800">
                            @if ($item->product->image_path)
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="size-full object-cover">
                            @else
                                <flux:icon name="photo" class="size-8 text-zinc-400" />
                            @endif
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    @if ($available)
                                        <a
                                            href="{{ route('shop.product', $item->product->slug) }}"
                                            wire:navigate
                                            class="line-clamp-2 font-medium text-zinc-900 hover:underline dark:text-white"
                                        >
                                            {{ $item->product->name }}
                                        </a>
                                    @else
                                        <span class="line-clamp-2 font-medium text-zinc-500">{{ $item->product->name }}</span>
                                    @endif

                                    <div class="text-sm text-zinc-500"><x-shop.price :product="$item->product" /></div>
                                </div>

                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    aria-label="Hapus dari keranjang"
                                    wire:click="remove({{ $item->id }})"
                                />
                            </div>

                            @if ($problem)
                                <flux:badge color="red" size="sm" class="w-fit">{{ $problem }}</flux:badge>
                            @endif

                            <div class="mt-auto flex flex-wrap items-center justify-between gap-3">
                                <div class="inline-flex items-center rounded-lg border border-zinc-200 dark:border-zinc-700">
                                    <button
                                        type="button"
                                        wire:click="decrement({{ $item->id }})"
                                        @disabled($item->quantity <= 1 || ! $available)
                                        aria-label="Kurangi jumlah"
                                        class="px-3 py-1.5 text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                    >
                                        <flux:icon name="minus" class="size-4" />
                                    </button>

                                    <span class="w-10 text-center text-sm font-medium text-zinc-900 dark:text-white">{{ $item->quantity }}</span>

                                    <button
                                        type="button"
                                        wire:click="increment({{ $item->id }})"
                                        @disabled(! $available || $item->quantity >= $item->product->stock)
                                        aria-label="Tambah jumlah"
                                        class="px-3 py-1.5 text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                    >
                                        <flux:icon name="plus" class="size-4" />
                                    </button>
                                </div>

                                <div class="font-semibold text-zinc-900 dark:text-white">
                                    {{ \App\Support\Rupiah::format($item->subtotal()) }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                <x-admin.panel title="Ringkasan Belanja" class="lg:sticky lg:top-24">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-zinc-500">Jumlah item</dt>
                            <dd class="font-medium text-zinc-900 dark:text-white">{{ $this->itemCount }}</dd>
                        </div>

                        <div class="flex justify-between border-t border-zinc-200 pt-3 text-base font-semibold text-zinc-900 dark:border-zinc-700 dark:text-white">
                            <dt>Total</dt>
                            <dd>{{ \App\Support\Rupiah::format($this->total) }}</dd>
                        </div>
                    </dl>

                    @if ($this->hasProblem)
                        <flux:text class="mt-4 text-sm text-amber-600 dark:text-amber-400">
                            Ada produk yang stoknya berubah atau sudah tidak tersedia. Sesuaikan jumlahnya atau hapus dari keranjang.
                        </flux:text>

                        <flux:button variant="primary" class="mt-5 w-full" disabled>Checkout</flux:button>
                    @else
                        <flux:button variant="primary" class="mt-5 w-full" :href="route('checkout')" wire:navigate>Checkout</flux:button>
                    @endif

                    <flux:button class="mt-3 w-full" :href="route('products')" wire:navigate>Lanjut Belanja</flux:button>
                </x-admin.panel>
            </div>
        </div>
    @endif
</div>