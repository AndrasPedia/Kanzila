<?php

use App\Models\Product;
use App\Models\SellerProfile;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.seller')] #[Title('Produk Saya')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Locked]
    public ?int $deletingId = null;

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
     * Semua query di halaman ini dibatasi ke produk milik toko ini.
     *
     * @return Builder<Product>
     */
    private function ownProducts(): Builder
    {
        return Product::query()->where('seller_profile_id', $this->profile->id);
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return $this->ownProducts()
            ->with('category')
            ->when($keyword !== '', fn ($query) => $query->where('name', 'like', '%'.$keyword.'%'))
            ->latest('id')
            ->paginate(10);
    }

    #[Computed]
    public function deletingProduct(): ?Product
    {
        return $this->deletingId ? $this->ownProducts()->find($this->deletingId) : null;
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(Auth::user()?->isSeller(), 403);
        abort_if($this->ownProducts()->whereKey($id)->doesntExist(), 404);

        $this->deletingId = $id;

        Flux::modal('delete-product')->show();
    }

    public function delete(): void
    {
        abort_unless(Auth::user()?->isSeller(), 403);

        $product = $this->deletingProduct;

        if ($product) {
            DB::transaction(function () use ($product) {
                $product->cartItems()->delete();
                $product->delete();
            });

            Flux::toast(variant: 'success', text: 'Produk "'.$product->name.'" berhasil dihapus.');
        }

        $this->deletingId = null;
        Flux::modal('delete-product')->close();

        unset($this->products);

        if ($this->products->isEmpty() && $this->products->currentPage() > 1) {
            $this->previousPage();
            unset($this->products);
        }
    }
}; ?>

<section class="w-full">
    {{-- Bar cari: menempel di bawah header biru saat halaman digulir di HP --}}
    <div class="sticky top-[4.5rem] z-[4] mb-4 flex items-center gap-3 rounded-xl border border-blue-100 bg-white p-3 shadow-sm lg:static lg:shadow-none dark:border-zinc-700 dark:bg-zinc-900">
        <div class="min-w-0 flex-1 sm:max-w-72 sm:flex-none">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari nama produk..."
            />
        </div>

        <flux:text class="hidden sm:ms-auto sm:block">{{ $this->products->total() }} produk</flux:text>

        <div class="shrink-0 sm:hidden">
            <flux:button variant="primary" icon="plus" :href="route('seller.products.create')" wire:navigate title="Tambah Produk" aria-label="Tambah Produk" />
        </div>

        <div class="hidden shrink-0 sm:block">
            <flux:button variant="primary" icon="plus" :href="route('seller.products.create')" wire:navigate>
                Tambah Produk
            </flux:button>
        </div>
        </flux:button>
    </div>

    <x-admin.panel flush>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Produk</th>
                        <th class="px-5 py-3 font-medium">Kategori</th>
                        <th class="px-5 py-3 font-medium">Harga</th>
                        <th class="px-5 py-3 font-medium">Stok</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->products as $product)
                        <tr wire:key="product-{{ $product->id }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-blue-50 dark:bg-zinc-800">
                                        @if ($product->image_path)
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                                        @else
                                            <flux:icon name="photo" class="size-5 text-blue-300" />
                                        @endif
                                    </div>

                                    <div class="min-w-0 truncate font-medium text-blue-950 dark:text-white">{{ $product->name }}</div>
                                </div>
                            </td>
                            <td class="px-5 py-3">{{ $product->category->name }}</td>
                            <td class="px-5 py-3 whitespace-nowrap"><x-shop.price :product="$product" :badge="true" /></td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-blue-950 dark:text-white">{{ $product->stock }}</span>

                                    @if ($product->isOutOfStock())
                                        <flux:badge color="red" size="sm">Habis</flux:badge>
                                    @elseif ($product->isLowStock())
                                        <flux:badge color="amber" size="sm">Menipis</flux:badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <flux:badge :color="$product->approval_status->color()" size="sm">{{ $product->approval_status->label() }}</flux:badge>

                                    @unless ($product->is_active)
                                        <flux:badge color="zinc" size="sm">Disembunyikan</flux:badge>
                                    @endunless
                                </div>

                                @if ($product->approval_note)
                                    <div class="mt-1 max-w-[14rem] text-xs text-red-600">Alasan: {{ $product->approval_note }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <flux:button size="sm" icon="pencil-square" :href="route('seller.products.edit', $product)" wire:navigate>
                                        Edit
                                    </flux:button>
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $product->id }})">
                                        Hapus
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-zinc-500">Belum ada produk. Klik "Tambah Produk" untuk mulai berjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->products->hasPages())
            <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                {{ $this->products->links() }}
            </div>
        @endif
    </x-admin.panel>

    <flux:modal name="delete-product" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus produk?</flux:heading>
                <flux:text class="mt-2">
                    <p>Produk <strong>{{ $this->deletingProduct?->name }}</strong> akan dihapus dari tokomu dan dari keranjang pelanggan.</p>
                    <p class="mt-2">Riwayat pesanan yang sudah ada tidak terpengaruh.</p>
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>