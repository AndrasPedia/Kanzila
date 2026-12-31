<?php

use App\Enums\SellerStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.shop')] #[Title('Toko')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Hanya toko yang sudah disetujui (toko ditolak atau ditangguhkan tidak tampil).
     *
     * @return LengthAwarePaginator<int, SellerProfile>
     */
    #[Computed]
    public function stores(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return SellerProfile::query()
            ->where('status', SellerStatus::Approved->value)
            ->when($keyword !== '', fn ($query) => $query->where('store_name', 'like', '%'.$keyword.'%'))
            ->orderBy('store_name')
            ->paginate(12);
    }

    /**
     * Jumlah produk yang tampil di toko, per toko pada halaman ini.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function productCounts(): array
    {
        return Product::query()
            ->active()
            ->whereIn('seller_profile_id', $this->stores->pluck('id')->all())
            ->toBase()
            ->selectRaw('seller_profile_id, count(*) as total')
            ->groupBy('seller_profile_id')
            ->pluck('total', 'seller_profile_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }
}; ?>

<div class="space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-4xl font-bold tracking-tight text-blue-950 sm:text-5xl dark:text-white">Toko</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $this->stores->total() }} toko berjualan di {{ config('app.name') }}</p>
        </div>

        <div class="w-full sm:w-64">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari nama toko..."
            />
        </div>
    </div>

    @if ($this->stores->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-600">
            <flux:icon name="building-storefront" class="mx-auto size-10 text-slate-400" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Toko tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->stores as $store)
                <a
                    href="{{ route('store.show', $store->slug) }}"
                    wire:navigate
                    wire:key="store-{{ $store->id }}"
                    class="group flex min-w-0 items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300 hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-blue-500"
                >
                    <x-shop.store-avatar :seller="$store" size="size-14 text-lg" />

                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold text-blue-950 group-hover:text-blue-800 dark:text-white dark:group-hover:text-blue-400">{{ $store->store_name }}</div>
                        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $store->description }}</p>
                        <div class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-blue-800 dark:text-blue-400">
                            <flux:icon name="cube" class="size-4" />
                            {{ $this->productCounts[$store->id] ?? 0 }} produk
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        @if ($this->stores->hasPages())
            <div>
                {{ $this->stores->links() }}
            </div>
        @endif
    @endif
</div>