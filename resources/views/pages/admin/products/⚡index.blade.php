<?php

use App\Enums\ApprovalStatus;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductApprovalService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Produk')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $approval = '';

    #[Locked]
    public ?int $deletingId = null;

    #[Locked]
    public ?int $rejectingId = null;

    public string $note = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedApproval(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $keyword = trim($this->search);
        $approval = ApprovalStatus::tryFrom($this->approval);

        return Product::query()
            ->with(['category', 'seller'])
            ->when($keyword !== '', fn ($query) => $query->where('name', 'like', '%'.$keyword.'%'))
            ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
            ->when($approval, fn ($query) => $query->where('approval_status', $approval->value))
            ->latest('id')
            ->paginate(10);
    }

    #[Computed]
    public function pendingCount(): int
    {
        return Product::query()->where('approval_status', ApprovalStatus::Pending->value)->count();
    }

    #[Computed]
    public function deletingProduct(): ?Product
    {
        return $this->deletingId ? Product::find($this->deletingId) : null;
    }

    public function approve(int $id): void
    {
        $this->perform($id, fn (ProductApprovalService $service, Product $product) => $service->approve($product), 'Produk disetujui dan tampil di toko.');
    }

    public function openReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->note = '';
        $this->resetValidation();

        Flux::modal('reject-product')->show();
    }

    public function reject(): void
    {
        $this->validate(
            ['note' => ['required', 'string', 'min:5', 'max:255']],
            [],
            ['note' => 'alasan'],
        );

        if ($this->rejectingId === null) {
            return;
        }

        $note = trim($this->note);

        $this->perform($this->rejectingId, fn (ProductApprovalService $service, Product $product) => $service->reject($product, $note), 'Produk ditolak.');

        Flux::modal('reject-product')->close();
        $this->reset(['rejectingId', 'note']);
    }

    private function perform(int $id, \Closure $action, string $success): void
    {
        try {
            $action(app(ProductApprovalService::class), Product::findOrFail($id));
        } catch (\InvalidArgumentException $e) {
            unset($this->products, $this->pendingCount);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->products, $this->pendingCount);
        Flux::toast(variant: 'success', text: $success);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;

        Flux::modal('delete-product')->show();
    }

    public function delete(): void
    {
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

        // Jika halaman saat ini menjadi kosong, mundur satu halaman.
        unset($this->products);

        if ($this->products->isEmpty() && $this->products->currentPage() > 1) {
            $this->previousPage();
            unset($this->products);
        }
    }
}; ?>

<section class="w-full max-lg:[&_:has(.admin-sticky-filter)]:overflow-clip!">
    <x-admin.panel flush>
        {{-- Filter. HP: dipecah jadi dua blok (wadah luar "contents"); blok pertama (cari + tambah) menempel di bawah header.
             sm ke atas: kembali jadi satu baris seperti semula. --}}
        <div class="max-sm:contents sm:flex sm:flex-wrap sm:items-center sm:gap-3 sm:border-b sm:border-zinc-200 sm:p-4 sm:dark:border-zinc-700">
            {{-- Cari + Tambah Produk --}}
            <div class="admin-sticky-filter flex items-center gap-2 border-b border-zinc-200 bg-white p-3 max-lg:sticky max-lg:top-[4.25rem] max-lg:z-[3] sm:contents dark:border-zinc-700 dark:bg-zinc-900">
                <div class="min-w-0 flex-1 sm:w-72 sm:flex-none">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Cari nama produk..."
                    />
                </div>

                <div class="shrink-0 sm:order-last">
                    <div class="sm:hidden">
                        <flux:button variant="primary" icon="plus" :href="route('admin.products.create')" wire:navigate title="Tambah Produk" aria-label="Tambah Produk" />
                    </div>

                    <div class="hidden sm:block">
                        <flux:button variant="primary" icon="plus" :href="route('admin.products.create')" wire:navigate>
                            Tambah Produk
                        </flux:button>
                    </div>
                </div>
            </div>

            {{-- Filter kategori, persetujuan, jumlah (ikut bergulir) --}}
            <div class="flex flex-col gap-3 border-b border-zinc-200 p-3 sm:contents dark:border-zinc-700">
                <x-admin.select wire:model.live="category" class="sm:w-auto">
                    <option value="">Semua kategori</option>
                    @foreach ($this->categories as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </x-admin.select>

                <x-admin.select wire:model.live="approval" class="sm:w-auto">
                    <option value="">Semua persetujuan</option>
                    @foreach (\App\Enums\ApprovalStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-admin.select>

                @if ($this->pendingCount > 0)
                    <button
                        type="button"
                        wire:click="$set('approval', 'pending')"
                        class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-200"
                    >
                        {{ $this->pendingCount }} menunggu persetujuan
                    </button>
                @endif

                <flux:text class="sm:ms-auto">{{ $this->products->total() }} produk</flux:text>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Produk</th>
                        <th class="px-5 py-3 font-medium">Penjual</th>
                        <th class="px-5 py-3 font-medium">Kategori</th>
                        <th class="px-5 py-3 font-medium">Harga</th>
                        <th class="px-5 py-3 font-medium">Stok</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->products as $product)
                        <tr wire:key="product-{{ $product->id }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        @if ($product->image_path)
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                                        @else
                                            <flux:icon name="photo" class="size-5 text-zinc-400" />
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-zinc-900 dark:text-white">{{ $product->name }}</div>
                                        @if ($product->is_featured)
                                            <flux:badge color="amber" size="sm">Unggulan</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $product->seller?->store_name ?? 'Toko' }}</td>
                            <td class="px-5 py-3">{{ $product->category->name }}</td>
                            <td class="px-5 py-3 whitespace-nowrap"><x-shop.price :product="$product" :badge="true" /></td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $product->stock }}</span>

                                    @if ($product->isOutOfStock())
                                        <flux:badge color="red" size="sm">Habis</flux:badge>
                                    @elseif ($product->isLowStock())
                                        <flux:badge color="amber" size="sm">Menipis</flux:badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    @if ($product->is_active)
                                        <flux:badge color="green" size="sm">Aktif</flux:badge>
                                    @else
                                        <flux:badge color="zinc" size="sm">Nonaktif</flux:badge>
                                    @endif

                                    @if ($product->seller_profile_id !== null)
                                        <flux:badge :color="$product->approval_status->color()" size="sm">{{ $product->approval_status->label() }}</flux:badge>
                                    @endif
                                </div>

                                @if ($product->approval_note)
                                    <div class="mt-1 max-w-[14rem] text-xs text-zinc-500">{{ $product->approval_note }}</div>
                                @endif
                            </td>
                                                        <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    @if ($product->seller_profile_id !== null)
                                        @if ($product->approval_status !== \App\Enums\ApprovalStatus::Approved)
                                            <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $product->id }})" title="Setujui" aria-label="Setujui" />
                                        @endif

                                        @if ($product->approval_status === \App\Enums\ApprovalStatus::Pending)
                                            <flux:button size="sm" icon="x-mark" wire:click="openReject({{ $product->id }})" title="Tolak" aria-label="Tolak" />
                                        @elseif ($product->approval_status === \App\Enums\ApprovalStatus::Approved)
                                            <flux:button size="sm" icon="arrow-uturn-left" wire:click="openReject({{ $product->id }})" title="Tarik" aria-label="Tarik" />
                                        @endif
                                    @endif

                                    <flux:button size="sm" icon="pencil-square" :href="route('admin.products.edit', $product)" wire:navigate title="Edit" aria-label="Edit" />
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $product->id }})" title="Hapus" aria-label="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-zinc-500">Tidak ada produk yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->products->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $this->products->links() }}
            </div>
        @endif
    </x-admin.panel>

    <flux:modal name="delete-product" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus produk?</flux:heading>
                <flux:text class="mt-2">
                    <p>Produk <strong>{{ $this->deletingProduct?->name }}</strong> akan dihapus dari toko dan dari keranjang pelanggan.</p>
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

    <flux:modal name="reject-product" class="w-full md:w-[28rem]">
        <form wire:submit="reject" class="space-y-5" novalidate>
            <div>
                <flux:heading size="lg">Tolak atau tarik produk</flux:heading>
                <flux:text class="mt-2">Produk disembunyikan dari toko. Alasan ini akan terlihat oleh penjual.</flux:text>
            </div>

            <flux:textarea wire:model="note" label="Alasan" rows="3" />

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger">Tolak</flux:button>
            </div>
        </form>
    </flux:modal>
</section>