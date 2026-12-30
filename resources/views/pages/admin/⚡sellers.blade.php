<?php

use App\Enums\OrderStatus;
use App\Enums\SellerStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Services\SellerService;
use App\Support\StoreSettings;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Penjual')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    #[Locked]
    public ?int $targetId = null;

    /** 'reject' atau 'suspend' */
    #[Locked]
    public string $noteAction = '';

    public string $note = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, SellerProfile>
     */
    #[Computed]
    public function profiles(): LengthAwarePaginator
    {
        $filter = SellerStatus::tryFrom($this->status);

        return SellerProfile::query()
            ->with('user')
            ->when($filter, fn ($query) => $query->where('status', $filter->value))
            ->latest('id')
            ->paginate(10);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        return SellerProfile::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Jumlah produk, jumlah pesanan (tanpa yang dibatalkan), penjualan (pesanan Selesai)
     * dan komisi yang sudah ditetapkan untuk toko-toko yang tampil di halaman ini.
     *
     * @return array{products: array<int, int>, orders: array<int, int>, sales: array<int, int>, commission: array<int, int>}
     */
    #[Computed]
    public function stats(): array
    {
        $ids = $this->profiles->pluck('id')->all();

        $products = Product::query()
            ->whereIn('seller_profile_id', $ids)
            ->toBase()
            ->selectRaw('seller_profile_id, count(*) as total')
            ->groupBy('seller_profile_id')
            ->pluck('total', 'seller_profile_id');

        $orders = Order::query()
            ->whereIn('seller_profile_id', $ids)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->toBase()
            ->selectRaw('seller_profile_id, count(*) as total')
            ->groupBy('seller_profile_id')
            ->pluck('total', 'seller_profile_id');

        $sales = Order::query()
            ->whereIn('seller_profile_id', $ids)
            ->where('status', OrderStatus::Completed->value)
            ->toBase()
            ->selectRaw('seller_profile_id, sum(total_amount) as total, sum(commission_amount) as commission')
            ->groupBy('seller_profile_id')
            ->get();

        return [
            'products' => $products->map(fn ($value) => (int) $value)->all(),
            'orders' => $orders->map(fn ($value) => (int) $value)->all(),
            'sales' => $sales->pluck('total', 'seller_profile_id')->map(fn ($value) => (int) $value)->all(),
            'commission' => $sales->pluck('commission', 'seller_profile_id')->map(fn ($value) => (int) $value)->all(),
        ];
    }

    /**
     * Seluruh komisi yang sudah ditetapkan, dari semua toko.
     */
    #[Computed]
    public function totalCommission(): int
    {
        return (int) Order::query()
            ->where('status', OrderStatus::Completed->value)
            ->sum('commission_amount');
    }

    public function approve(int $id): void
    {
        $this->perform($id, fn (SellerService $service, SellerProfile $profile) => $service->approve($profile), 'Penjual disetujui.');
    }

    public function reinstate(int $id): void
    {
        $this->perform($id, fn (SellerService $service, SellerProfile $profile) => $service->reinstate($profile), 'Penjual diaktifkan kembali.');
    }

    public function openNote(int $id, string $action): void
    {
        if (! in_array($action, ['reject', 'suspend'], true)) {
            return;
        }

        $this->targetId = $id;
        $this->noteAction = $action;
        $this->note = '';
        $this->resetValidation();

        Flux::modal('seller-note')->show();
    }

    public function submitNote(): void
    {
        $this->validate(
            ['note' => ['required', 'string', 'min:5', 'max:255']],
            [],
            ['note' => 'alasan'],
        );

        if ($this->targetId === null) {
            return;
        }

        $note = trim($this->note);

        if ($this->noteAction === 'suspend') {
            $this->perform($this->targetId, fn (SellerService $service, SellerProfile $profile) => $service->suspend($profile, $note), 'Penjual ditangguhkan.');
        } else {
            $this->perform($this->targetId, fn (SellerService $service, SellerProfile $profile) => $service->reject($profile, $note), 'Pengajuan ditolak.');
        }

        Flux::modal('seller-note')->close();
        $this->reset(['targetId', 'noteAction', 'note']);
    }

    private function perform(int $id, \Closure $action, string $success): void
    {
        try {
            $action(app(SellerService::class), SellerProfile::findOrFail($id));
        } catch (\InvalidArgumentException $e) {
            unset($this->profiles, $this->counts, $this->stats);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->profiles, $this->counts, $this->stats);
        Flux::toast(variant: 'success', text: $success);
    }
}; ?>

<section class="w-full space-y-6">
    {{-- Ringkasan komisi --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Total komisi diterima</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($this->totalCommission) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">dari pesanan penjual yang selesai</div>
        </div>

        <a
            href="{{ route('admin.store') }}"
            wire:navigate
            class="rounded-2xl border border-blue-100 bg-white p-5 transition hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Persentase komisi saat ini</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ StoreSettings::formatPercent(StoreSettings::commissionRate()) }}%</div>
            <div class="mt-1 text-xs text-blue-700">Ubah di Pengaturan Toko &rarr;</div>
        </a>
    </div>

    {{-- Tab status --}}
    <div class="sticky top-[4.5rem] z-[4] flex gap-2 overflow-x-auto whitespace-nowrap rounded-xl border border-blue-100 bg-white p-2 shadow-sm lg:static lg:flex-wrap lg:overflow-visible lg:whitespace-normal lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none dark:border-zinc-700 dark:bg-zinc-900 dark:lg:bg-transparent">
        @foreach ([['pending', 'Menunggu'], ['approved', 'Disetujui'], ['rejected', 'Ditolak'], ['suspended', 'Ditangguhkan'], ['all', 'Semua']] as [$value, $label])
            <button
                type="button"
                wire:key="tab-{{ $value }}"
                wire:click="$set('status', '{{ $value }}')"
                @class([
                    'rounded-full border px-4 py-2 text-sm font-medium transition',
                    'border-blue-700 bg-blue-700 text-white' => $status === $value,
                    'border-blue-200 bg-white text-blue-950 hover:bg-blue-50 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white' => $status !== $value,
                ])
            >
                {{ $label }}
                <span class="ms-1 opacity-70">{{ $value === 'all' ? array_sum($this->counts) : ($this->counts[$value] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    <x-admin.panel flush>
        @php($stats = $this->stats)

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Toko</th>
                        <th class="px-5 py-3 font-medium">Pemilik</th>
                        <th class="px-5 py-3 font-medium">Produk</th>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 font-medium">Penjualan</th>
                        <th class="px-5 py-3 font-medium">Komisi</th>
                        <th class="px-5 py-3 font-medium">Diajukan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->profiles as $profile)
                        <tr wire:key="seller-{{ $profile->id }}">
                            <td class="max-w-xs px-5 py-3">
                                <div class="font-medium text-blue-950 dark:text-white">{{ $profile->store_name }}</div>
                                <div class="text-xs text-zinc-500">{{ $profile->phone }}</div>
                                <div class="mt-1 line-clamp-2 text-xs text-blue-900/70 dark:text-zinc-400">{{ $profile->description }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <div>{{ $profile->user->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $profile->user->email }}</div>
                            </td>
                            <td class="px-5 py-3">{{ $stats['products'][$profile->id] ?? 0 }}</td>
                            <td class="px-5 py-3">{{ $stats['orders'][$profile->id] ?? 0 }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($stats['sales'][$profile->id] ?? 0) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($stats['commission'][$profile->id] ?? 0) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $profile->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$profile->status->color()" size="sm">{{ $profile->status->label() }}</flux:badge>
                                @if ($profile->status_note)
                                    <div class="mt-1 max-w-[14rem] text-xs text-zinc-500">{{ $profile->status_note }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    @if ($profile->status === \App\Enums\SellerStatus::Pending || $profile->status === \App\Enums\SellerStatus::Rejected)
                                        <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $profile->id }})" title="Setujui" aria-label="Setujui" />
                                    @endif

                                    @if ($profile->status === \App\Enums\SellerStatus::Pending)
                                        <flux:button size="sm" variant="danger" icon="x-mark" wire:click="openNote({{ $profile->id }}, 'reject')" title="Tolak" aria-label="Tolak" />
                                    @endif

                                    @if ($profile->status === \App\Enums\SellerStatus::Approved)
                                        <flux:button size="sm" icon="no-symbol" wire:click="openNote({{ $profile->id }}, 'suspend')" title="Tangguhkan" aria-label="Tangguhkan" />
                                    @endif

                                    @if ($profile->status === \App\Enums\SellerStatus::Suspended)
                                        <flux:button size="sm" icon="arrow-path" wire:click="reinstate({{ $profile->id }})" title="Aktifkan kembali" aria-label="Aktifkan kembali" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-zinc-500">Tidak ada data penjual.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->profiles->hasPages())
            <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                {{ $this->profiles->links() }}
            </div>
        @endif
    </x-admin.panel>

    <flux:modal name="seller-note" class="w-full md:w-[28rem]">
        <form wire:submit="submitNote" class="space-y-5" novalidate>
            <div>
                <flux:heading size="lg">{{ $noteAction === 'suspend' ? 'Tangguhkan penjual' : 'Tolak pengajuan' }}</flux:heading>
                <flux:text class="mt-2">Alasan ini akan terlihat oleh pemilik toko.</flux:text>
            </div>

            <flux:textarea wire:model="note" label="Alasan" rows="3" />

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger">{{ $noteAction === 'suspend' ? 'Tangguhkan' : 'Tolak' }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>