<?php

use App\Enums\OrderStatus;
use App\Exports\SalesExport;
use App\Models\Order;
use App\Models\SellerProfile;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

new #[Layout('layouts.admin')] #[Title('Pesanan')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    /** '' = semua, 'store' = pesanan toko (admin), selain itu id profil penjual. */
    #[Url]
    public string $seller = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSeller(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'seller', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    private function parseDate(string $value): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Exception) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * Toko penjual yang punya pesanan, untuk pilihan filter.
     *
     * @return Collection<int, SellerProfile>
     */
    #[Computed]
    public function sellers(): Collection
    {
        return SellerProfile::query()
            ->whereIn('id', Order::query()->whereNotNull('seller_profile_id')->select('seller_profile_id'))
            ->orderBy('store_name')
            ->get(['id', 'store_name']);
    }

    /**
     * Query pesanan sesuai filter aktif, tanpa urutan (dipakai tabel dan ekspor).
     *
     * @return Builder<Order>
     */
    private function filtered(): Builder
    {
        $keyword = trim($this->search);
        $status = OrderStatus::tryFrom($this->status);
        $from = $this->parseDate($this->dateFrom);
        $to = $this->parseDate($this->dateTo);

        return Order::query()
            ->with(['user', 'seller'])
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('order_number', 'like', '%'.$keyword.'%')
                        ->orWhere('recipient_name', 'like', '%'.$keyword.'%');
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($this->seller === 'store', fn ($query) => $query->whereNull('seller_profile_id'))
            ->when(ctype_digit($this->seller), fn ($query) => $query->where('seller_profile_id', (int) $this->seller))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()));
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return $this->filtered()
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);
    }

    #[Computed]
    public function hasFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->status !== ''
            || $this->seller !== ''
            || $this->dateFrom !== ''
            || $this->dateTo !== '';
    }

    public function export(): ?BinaryFileResponse
    {
        $query = $this->filtered();

        if (! $query->exists()) {
            Flux::toast(variant: 'warning', text: 'Tidak ada pesanan untuk diekspor.');

            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'penjualan_');

        (new SalesExport($query))->write($path);

        return response()
            ->download(
                $path,
                'penjualan-'.now()->format('Ymd-His').'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            )
            ->deleteFileAfterSend(true);
    }
}; ?>

<section class="w-full max-lg:[&_:has(.admin-sticky-filter)]:overflow-clip!">
    <x-admin.panel flush>
        {{-- Filter. HP: hanya kotak cari yang menempel di bawah header, sisanya ikut bergulir.
             sm ke atas: dua baris seperti semula. --}}
        <div class="max-sm:contents sm:flex sm:flex-col sm:gap-3 sm:border-b sm:border-blue-100 sm:p-4 sm:dark:border-zinc-700">
            <div class="max-sm:contents sm:flex sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                <div class="admin-sticky-filter flex items-center gap-2 border-b border-blue-100 bg-white p-3 max-lg:sticky max-lg:top-[4.25rem] max-lg:z-[3] sm:contents dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="min-w-0 flex-1 sm:w-80 sm:flex-none">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            icon="magnifying-glass"
                            placeholder="Cari no. pesanan atau penerima..."
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-b border-blue-100 p-3 sm:contents dark:border-zinc-700">
                    <x-admin.select wire:model.live="status" class="sm:w-auto">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\OrderStatus::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </x-admin.select>

                    <x-admin.select wire:model.live="seller" class="sm:w-auto">
                        <option value="">Semua penjual</option>
                        <option value="store">Toko (admin)</option>
                        @foreach ($this->sellers as $option)
                            <option value="{{ $option->id }}">{{ $option->store_name }}</option>
                        @endforeach
                    </x-admin.select>

                    <flux:text class="sm:ms-auto">{{ $this->orders->total() }} pesanan</flux:text>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-b border-blue-100 p-3 sm:flex-row sm:flex-wrap sm:items-end sm:border-0 sm:p-0 dark:border-zinc-700">
                <div class="flex items-center gap-2">
                    <label class="text-sm text-blue-900/70 dark:text-zinc-400" for="date-from">Dari</label>
                    <flux:input id="date-from" type="date" wire:model.live="dateFrom" class="sm:w-44" />
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-sm text-blue-900/70 dark:text-zinc-400" for="date-to">Sampai</label>
                    <flux:input id="date-to" type="date" wire:model.live="dateTo" class="sm:w-44" />
                </div>

                @if ($this->hasFilters)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="text-start text-sm font-medium text-blue-700 hover:underline"
                    >
                        Reset filter
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="export"
                    wire:loading.attr="disabled"
                    wire:target="export"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-blue-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60 sm:ms-auto"
                >
                    <flux:icon name="arrow-down-tray" class="size-4" />
                    <span wire:loading.remove wire:target="export">Export Excel</span>
                    <span wire:loading wire:target="export">Menyiapkan...</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Pesanan</th>
                        <th class="px-5 py-3 font-medium">Pelanggan</th>
                        <th class="px-5 py-3 font-medium">Penjual</th>
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                        <th class="px-5 py-3 font-medium">Total</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                            <td class="px-5 py-3">
                                <div>{{ $order->user->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $order->user->email }}</div>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $order->seller?->store_name ?? 'Toko' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                            </td>
                            <td class="px-5 py-3 text-end">
                                <flux:button size="sm" icon="eye" :href="route('admin.orders.show', $order)" wire:navigate title="Detail" aria-label="Detail" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-zinc-500">Tidak ada pesanan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->orders->hasPages())
            <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                {{ $this->orders->links() }}
            </div>
        @endif
    </x-admin.panel>
</section>