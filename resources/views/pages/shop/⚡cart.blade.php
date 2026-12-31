<?php

use App\Models\Category;
use App\Services\CartService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.shop')] #[Title('Keranjang')] class extends Component {
    /** Id item keranjang yang dicentang (dari checkbox, bisa berupa string). */
    public array $selected = [];

    public function mount(): void
    {
        // Awalnya semua produk yang bisa dibeli sudah tercentang.
        $this->selected = $this->selectableIds;
    }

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

    /**
     * Id item yang boleh dipilih (produk bermasalah tidak bisa dicentang).
     *
     * @return list<int>
     */
    #[Computed]
    public function selectableIds(): array
    {
        return $this->items
            ->filter(fn ($item) => $item->problem() === null)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** Item yang dicentang dan boleh dibeli; divalidasi ulang di server. */
    #[Computed]
    public function selectedItems(): Collection
    {
        $ids = array_map('intval', $this->selected);

        return $this->items
            ->filter(fn ($item) => in_array($item->id, $ids, true) && $item->problem() === null)
            ->values();
    }

    #[Computed]
    public function selectedCount(): int
    {
        return (int) $this->selectedItems->sum('quantity');
    }

    #[Computed]
    public function allSelected(): bool
    {
        return $this->selectableIds !== []
            && $this->selectedItems->count() === count($this->selectableIds);
    }

    #[Computed]
    public function total(): int
    {
        return (int) $this->selectedItems->sum(fn ($item) => $item->subtotal());
    }

    /** True bila ada produk di keranjang yang bermasalah (stok berubah / tidak tersedia). */
    #[Computed]
    public function hasProblem(): bool
    {
        return $this->items->contains(fn ($item) => $item->problem() !== null);
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->limit(8)->get();
    }

    public function toggleAll(): void
    {
        $this->selected = $this->allSelected ? [] : $this->selectableIds;

        $this->refreshTotals();
    }

    public function updatedSelected(): void
    {
        $this->refreshTotals();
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

    /** Simpan pilihan di server, lalu buka checkout hanya untuk produk yang dicentang. */
    public function checkout(): void
    {
        $ids = $this->selectedItems->pluck('id')->all();

        if ($ids === []) {
            Flux::toast(variant: 'warning', text: 'Pilih minimal satu produk untuk di-checkout.');

            return;
        }

        session(['checkout_items' => $ids]);

        $this->redirectRoute('checkout', ['pilih' => 1], navigate: true);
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

        $this->refreshTotals();

        // Buang pilihan untuk item yang sudah dihapus atau jadi bermasalah.
        $this->selected = array_values(array_intersect(array_map('intval', $this->selected), $this->selectableIds));

        $this->dispatch('cart-updated');
    }

    private function refreshTotals(): void
    {
        unset(
            $this->items,
            $this->itemCount,
            $this->selectableIds,
            $this->selectedItems,
            $this->selectedCount,
            $this->allSelected,
            $this->total,
            $this->hasProblem,
        );
    }
}; ?>

<div class="space-y-8">
    <nav class="text-sm text-blue-800 dark:text-blue-400">
        <a href="{{ route('home') }}" wire:navigate class="hover:underline">Beranda</a>
        <span class="text-slate-500">/ Keranjang</span>
    </nav>

    @if ($this->items->isEmpty())
        {{-- Keranjang kosong --}}
        <section class="mx-auto flex max-w-2xl flex-col items-center py-6 text-center">
            <div class="relative aspect-square w-60 overflow-hidden rounded-t-[7rem] rounded-b-3xl bg-blue-50 dark:bg-zinc-800" aria-hidden="true">
                <div class="absolute end-[18%] top-[16%] size-10 rounded-full bg-white dark:bg-zinc-700"></div>
                <div class="absolute bottom-0 start-[20%] h-[56%] w-[38%] rounded-t-full bg-blue-800"></div>
                <div class="absolute bottom-0 start-[56%] h-[36%] w-[26%] rounded-t-full bg-blue-950"></div>
            </div>

            <h1 class="mt-8 text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">Keranjangmu masih kosong</h1>
            <p class="mt-4 max-w-md text-slate-600 dark:text-zinc-400">
                Yuk, jelajahi produk {{ config('app.name') }} dan tambahkan yang kamu suka.
            </p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a
                    href="{{ route('products') }}"
                    wire:navigate
                    class="rounded-full bg-blue-800 px-7 py-3 text-sm font-semibold text-white transition hover:bg-blue-900"
                >
                    Mulai belanja
                </a>
                <a
                    href="{{ route('home') }}"
                    wire:navigate
                    class="rounded-full border border-blue-950 px-7 py-3 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white dark:border-zinc-400 dark:text-white dark:hover:bg-white dark:hover:text-blue-950"
                >
                    Kembali ke beranda
                </a>
            </div>

            @if ($this->categories->isNotEmpty())
                <div class="mt-14">
                    <p class="text-xl text-blue-950 dark:text-white">Atau mulai dari kategori</p>

                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        @foreach ($this->categories as $category)
                            <a
                                href="{{ route('products', ['category' => $category->slug]) }}"
                                wire:navigate
                                wire:key="cart-category-{{ $category->id }}"
                                class="rounded-full border border-slate-300 px-5 py-2 text-sm font-medium text-blue-950 transition hover:border-blue-800 dark:border-zinc-600 dark:text-zinc-200"
                            >
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @else
        <div>
            <h1 class="text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">Keranjang belanja</h1>
            <p class="mt-3 text-slate-600 dark:text-zinc-400">{{ $this->itemCount }} produk di keranjangmu.</p>
        </div>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-3">
            {{-- Daftar produk --}}
            <div class="min-w-0 lg:col-span-2">
                {{-- Pilih semua --}}
                <div class="flex items-center justify-between gap-3 border-t border-blue-100 py-4 dark:border-zinc-700">
                    <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-blue-950 dark:text-white">
                        <input
                            type="checkbox"
                            wire:click="toggleAll"
                            @checked($this->allSelected)
                            @disabled($this->selectableIds === [])
                            class="size-5 rounded border-slate-300 text-blue-800 focus:ring-blue-800 dark:border-zinc-600 dark:bg-zinc-800"
                        >
                        Pilih semua
                    </label>

                    <span class="text-sm text-slate-500">{{ $this->selectedItems->count() }} dari {{ $this->items->count() }} dipilih</span>
                </div>

                <div class="border-t border-blue-100 dark:border-zinc-700">
                    @foreach ($this->items as $item)
                        @php($problem = $item->problem())
                        @php($available = $item->product && ! $item->product->trashed() && $item->product->isAvailable())

                        <div
                            wire:key="item-{{ $item->id }}"
                            class="flex gap-3 border-b border-blue-100 py-6 sm:gap-5 dark:border-zinc-700"
                        >
                            <div class="flex items-center">
                                <input
                                    type="checkbox"
                                    wire:model.live="selected"
                                    value="{{ $item->id }}"
                                    @disabled($problem !== null)
                                    aria-label="Pilih {{ $item->product->name }}"
                                    class="size-5 rounded border-slate-300 text-blue-800 focus:ring-blue-800 disabled:opacity-40 dark:border-zinc-600 dark:bg-zinc-800"
                                >
                            </div>

                            <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-blue-50 sm:size-32 dark:bg-zinc-800">
                                @if ($item->product->image_path)
                                    <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="size-full object-cover">
                                @else
                                    <flux:icon name="photo" class="size-8 text-blue-300" />
                                @endif
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="text-xs text-slate-500">{{ $item->product->category?->name }}</p>

                                        @if ($available)
                                            <a
                                                href="{{ route('shop.product', $item->product->slug) }}"
                                                wire:navigate
                                                class="line-clamp-2 text-lg font-semibold text-blue-950 hover:text-blue-800 dark:text-white dark:hover:text-blue-400"
                                            >
                                                {{ $item->product->name }}
                                            </a>
                                        @else
                                            <span class="line-clamp-2 text-lg font-semibold text-slate-500">{{ $item->product->name }}</span>
                                        @endif
                                    </div>

                                    <div class="shrink-0 text-end">
                                        <p class="font-semibold text-blue-800 dark:text-blue-400">{{ \App\Support\Rupiah::format($item->subtotal()) }}</p>
                                        <p class="text-xs text-slate-500"><x-shop.price :product="$item->product" /> per item</p>
                                    </div>
                                </div>

                                @if ($problem)
                                    <flux:badge color="red" size="sm" class="mt-2 w-fit">{{ $problem }}</flux:badge>
                                @endif

                                <div class="mt-auto flex flex-wrap items-center gap-5 pt-4">
                                    <div class="inline-flex items-center rounded-full border border-slate-300 dark:border-zinc-600">
                                        <button
                                            type="button"
                                            wire:click="decrement({{ $item->id }})"
                                            @disabled($item->quantity <= 1 || ! $available)
                                            aria-label="Kurangi jumlah"
                                            class="rounded-s-full px-4 py-2 text-slate-700 hover:bg-blue-50 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                        >
                                            <flux:icon name="minus" class="size-4" />
                                        </button>

                                        <span class="w-8 text-center text-sm font-semibold text-blue-950 dark:text-white">{{ $item->quantity }}</span>

                                        <button
                                            type="button"
                                            wire:click="increment({{ $item->id }})"
                                            @disabled(! $available || $item->quantity >= $item->product->stock)
                                            aria-label="Tambah jumlah"
                                            class="rounded-e-full px-4 py-2 text-slate-700 hover:bg-blue-50 disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                        >
                                            <flux:icon name="plus" class="size-4" />
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="remove({{ $item->id }})"
                                        class="text-sm font-medium text-slate-500 transition hover:text-red-600"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('products') }}" wire:navigate class="mt-8 inline-block text-sm font-semibold text-blue-800 hover:underline dark:text-blue-400">
                    &larr; Lanjut belanja
                </a>
            </div>

            {{-- Ringkasan pesanan --}}
            <div>
                <div class="rounded-3xl bg-blue-50 p-6 sm:p-8 lg:sticky lg:top-24 dark:bg-zinc-800/60">
                    <h2 class="text-2xl font-bold text-blue-950 dark:text-white">Ringkasan pesanan</h2>

                    <dl class="mt-6 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">Jumlah produk dipilih</dt>
                            <dd class="font-medium text-blue-950 dark:text-white">{{ $this->selectedCount }}</dd>
                        </div>

                        <div class="flex justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">Subtotal</dt>
                            <dd class="font-medium text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($this->total) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-end justify-between border-t border-blue-100 pt-5 dark:border-zinc-700">
                        <span class="text-lg text-blue-950 dark:text-white">Total</span>
                        <span class="text-2xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($this->total) }}</span>
                    </div>

                    @if ($this->hasProblem)
                        <p class="mt-5 text-sm text-amber-600 dark:text-amber-400">
                            Ada produk yang stoknya berubah atau sudah tidak tersedia, jadi tidak bisa dipilih. Sesuaikan jumlahnya atau hapus dari keranjang.
                        </p>
                    @endif

                    <button
                        type="button"
                        wire:click="checkout"
                        wire:loading.attr="disabled"
                        wire:target="checkout"
                        @disabled($this->selectedItems->isEmpty())
                        class="mt-5 block w-full rounded-full bg-blue-800 px-6 py-4 text-center text-sm font-semibold text-white transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Checkout ({{ $this->selectedItems->count() }})
                    </button>

                    @if ($this->selectedItems->isEmpty())
                        <p class="mt-3 text-center text-xs text-slate-500">Centang minimal satu produk untuk checkout.</p>
                    @endif

                    <ul class="mt-6 space-y-2 text-sm text-slate-600 dark:text-zinc-400">
                        <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-800"></span> Stok dicek ulang saat checkout</li>
                        <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-blue-800"></span> Harga dikunci saat pesanan dibuat</li>
                    </ul>
                </div>
            </div>
        </div>
    @endif
</div>