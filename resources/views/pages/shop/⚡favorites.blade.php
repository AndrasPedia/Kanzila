<?php

use App\Models\Product;
use App\Services\FavoriteService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.user')] #[Title('Favorit Saya')] class extends Component {
    use WithPagination;

    /**
     * Produk favorit, yang terakhir ditambahkan tampil lebih dulu.
     * Produk yang sudah nonaktif atau dihapus tidak ditampilkan.
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->select('products.*')
            ->join('favorites', 'favorites.product_id', '=', 'products.id')
            ->where('favorites.user_id', Auth::id())
            ->active()
            ->with('category')
            ->orderByDesc('favorites.id')
            ->paginate(12);
    }

    public function remove(int $productId): void
    {
        app(FavoriteService::class)->remove((int) Auth::id(), $productId);

        unset($this->products);

        // Jika halaman ini jadi kosong setelah penghapusan, mundur satu halaman.
        if ($this->products->isEmpty() && $this->getPage() > 1) {
            $this->previousPage();
            unset($this->products);
        }

        Flux::toast(variant: 'success', text: 'Dihapus dari favorit.');
    }
}; ?>

<div class="space-y-6">
    <p class="text-sm text-blue-900/70 dark:text-zinc-400">Produk yang kamu simpan untuk dibeli nanti.</p>

    @if ($this->products->isEmpty())
        <div class="rounded-2xl border border-dashed border-blue-200 bg-white py-16 text-center dark:border-zinc-600 dark:bg-zinc-900">
            <flux:icon name="heart" class="mx-auto size-10 text-blue-300" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada favorit</p>
            <p class="mt-1 text-sm text-blue-900/60 dark:text-zinc-400">Tekan ikon hati di halaman produk untuk menyimpannya di sini.</p>
            <a
                href="{{ route('products') }}"
                wire:navigate
                class="mt-4 inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Jelajahi Produk
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-5 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($this->products as $product)
                <div class="relative" wire:key="favorite-{{ $product->id }}">
                    <x-shop.product-card :product="$product" />

                    <button
                        type="button"
                        wire:click="remove({{ $product->id }})"
                        wire:loading.attr="disabled"
                        wire:target="remove({{ $product->id }})"
                        aria-label="Hapus dari favorit"
                        class="absolute end-3 top-3 z-10 flex size-9 items-center justify-center rounded-full bg-white/90 shadow-xs transition hover:bg-white disabled:opacity-60"
                    >
                        <flux:icon name="heart" variant="solid" class="size-5 text-red-500" />
                    </button>
                </div>
            @endforeach
        </div>

        @if ($this->products->hasPages())
            <div>{{ $this->products->links() }}</div>
        @endif
    @endif
</div>