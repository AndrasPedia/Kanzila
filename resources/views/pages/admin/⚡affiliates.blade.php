<?php

use App\Enums\AffiliateCodeRequestStatus;
use App\Enums\AffiliateStatus;
use App\Enums\OrderStatus;
use App\Models\AffiliateCodeRequest;
use App\Models\AffiliatePoint;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Services\AffiliateService;
use App\Support\StoreSettings;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Affiliate')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    /** Id affiliate (reject, suspend) atau id pengajuan kode (reject-code), sesuai $noteAction. */
    #[Locked]
    public ?int $targetId = null;

    /** 'reject', 'suspend', atau 'reject-code' */
    #[Locked]
    public string $noteAction = '';

    public string $note = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, AffiliateProfile>
     */
    #[Computed]
    public function profiles(): LengthAwarePaginator
    {
        $filter = AffiliateStatus::tryFrom($this->status);

        return AffiliateProfile::query()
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
        return AffiliateProfile::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Pengajuan kode yang menunggu keputusan, yang paling lama dulu.
     *
     * @return Collection<int, AffiliateCodeRequest>
     */
    #[Computed]
    public function codeRequests(): Collection
    {
        return AffiliateCodeRequest::query()
            ->with('affiliate.user')
            ->where('status', AffiliateCodeRequestStatus::Pending->value)
            ->oldest('id')
            ->get();
    }

    /**
     * Jumlah pesanan (tanpa yang dibatalkan) dan total poin untuk affiliate yang tampil di halaman ini.
     *
     * @return array{orders: array<int, int>, points: array<int, int>}
     */
    #[Computed]
    public function stats(): array
    {
        $ids = $this->profiles->pluck('id')->all();

        $orders = Order::query()
            ->whereIn('affiliate_profile_id', $ids)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->toBase()
            ->selectRaw('affiliate_profile_id, count(*) as total')
            ->groupBy('affiliate_profile_id')
            ->pluck('total', 'affiliate_profile_id');

        $points = AffiliatePoint::query()
            ->whereIn('affiliate_profile_id', $ids)
            ->toBase()
            ->selectRaw('affiliate_profile_id, sum(points) as total')
            ->groupBy('affiliate_profile_id')
            ->pluck('total', 'affiliate_profile_id');

        return [
            'orders' => $orders->map(fn ($value) => (int) $value)->all(),
            'points' => $points->map(fn ($value) => (int) $value)->all(),
        ];
    }

    /**
     * Seluruh poin yang sudah dibagikan ke semua affiliate.
     */
    #[Computed]
    public function totalPoints(): int
    {
        return (int) AffiliatePoint::query()->sum('points');
    }

    public function approve(int $id): void
    {
        $this->perform($id, fn (AffiliateService $service, AffiliateProfile $profile) => $service->approve($profile), 'Affiliate disetujui.');
    }

    public function reinstate(int $id): void
    {
        $this->perform($id, fn (AffiliateService $service, AffiliateProfile $profile) => $service->reinstate($profile), 'Affiliate diaktifkan kembali.');
    }

    public function approveCode(int $id): void
    {
        $this->performCode($id, fn (AffiliateService $service, AffiliateCodeRequest $request) => $service->approveCode($request), 'Kode disetujui dan langsung berlaku.');
    }

    public function openNote(int $id, string $action): void
    {
        if (! in_array($action, ['reject', 'suspend', 'reject-code'], true)) {
            return;
        }

        $this->targetId = $id;
        $this->noteAction = $action;
        $this->note = '';
        $this->resetValidation();

        Flux::modal('affiliate-note')->show();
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

        if ($this->noteAction === 'reject-code') {
            $this->performCode($this->targetId, fn (AffiliateService $service, AffiliateCodeRequest $request) => $service->rejectCode($request, $note), 'Pengajuan kode ditolak.');
        } elseif ($this->noteAction === 'suspend') {
            $this->perform($this->targetId, fn (AffiliateService $service, AffiliateProfile $profile) => $service->suspend($profile, $note), 'Affiliate ditangguhkan.');
        } else {
            $this->perform($this->targetId, fn (AffiliateService $service, AffiliateProfile $profile) => $service->reject($profile, $note), 'Pengajuan ditolak.');
        }

        Flux::modal('affiliate-note')->close();
        $this->reset(['targetId', 'noteAction', 'note']);
    }

    private function perform(int $id, \Closure $action, string $success): void
    {
        try {
            $action(app(AffiliateService::class), AffiliateProfile::findOrFail($id));
        } catch (\InvalidArgumentException $e) {
            unset($this->profiles, $this->counts, $this->stats);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->profiles, $this->counts, $this->stats);
        Flux::toast(variant: 'success', text: $success);
    }

    private function performCode(int $id, \Closure $action, string $success): void
    {
        try {
            $action(app(AffiliateService::class), AffiliateCodeRequest::findOrFail($id));
        } catch (\InvalidArgumentException $e) {
            unset($this->codeRequests, $this->profiles, $this->stats);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->codeRequests, $this->profiles, $this->stats);
        Flux::toast(variant: 'success', text: $success);
    }
}; ?>

<section class="w-full space-y-6">
    {{-- Ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Total poin dibagikan</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ number_format($this->totalPoints, 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">1 poin = Rp 1</div>
        </div>

        <a
            href="{{ route('admin.store') }}"
            wire:navigate
            class="rounded-2xl border border-blue-100 bg-white p-5 transition hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Poin untuk affiliate</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ StoreSettings::formatPercent(StoreSettings::affiliatePointRate()) }}%</div>
            <div class="mt-1 text-xs text-blue-700">Ubah di Pengaturan Toko &rarr;</div>
        </a>

        <a
            href="{{ route('admin.store') }}"
            wire:navigate
            class="rounded-2xl border border-blue-100 bg-white p-5 transition hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Diskon untuk pembeli</div>
            <div class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">{{ StoreSettings::formatPercent(StoreSettings::referralDiscountRate()) }}%</div>
            <div class="mt-1 text-xs text-blue-700">Ubah di Pengaturan Toko &rarr;</div>
        </a>
    </div>

    {{-- Permintaan kode --}}
    @if ($this->codeRequests->isNotEmpty())
        <x-admin.panel title="Permintaan kode ({{ $this->codeRequests->count() }})" description="Affiliate mengajukan kode baru atau mengganti kodenya." flush>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Affiliate</th>
                            <th class="px-5 py-3 font-medium">Kode sekarang</th>
                            <th class="px-5 py-3 font-medium">Kode diajukan</th>
                            <th class="px-5 py-3 font-medium">Diajukan</th>
                            <th class="px-5 py-3 font-medium text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                        @foreach ($this->codeRequests as $request)
                            <tr wire:key="code-request-{{ $request->id }}">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-blue-950 dark:text-white">{{ $request->affiliate->user->name }}</div>
                                    <div class="text-xs text-zinc-500">{{ $request->affiliate->user->email }}</div>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap font-mono">{{ $request->affiliate->code ?? '-' }}</td>
                                <td class="px-5 py-3 whitespace-nowrap font-mono font-bold text-blue-950 dark:text-white">{{ $request->code }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ $request->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 text-end whitespace-nowrap">
                                    <div class="flex justify-end gap-2">
                                        <flux:button size="sm" variant="primary" icon="check" wire:click="approveCode({{ $request->id }})" title="Setujui" aria-label="Setujui" />
                                        <flux:button size="sm" variant="danger" icon="x-mark" wire:click="openNote({{ $request->id }}, 'reject-code')" title="Tolak" aria-label="Tolak" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.panel>
    @endif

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
                        <th class="px-5 py-3 font-medium">Affiliate</th>
                        <th class="px-5 py-3 font-medium">Rencana promosi</th>
                        <th class="px-5 py-3 font-medium">Kode</th>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 font-medium">Poin</th>
                        <th class="px-5 py-3 font-medium">Diajukan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                    @forelse ($this->profiles as $profile)
                        <tr wire:key="affiliate-{{ $profile->id }}">
                            <td class="px-5 py-3">
                                <div class="font-medium text-blue-950 dark:text-white">{{ $profile->user->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $profile->user->email }}</div>
                                <div class="text-xs text-zinc-500">{{ $profile->phone }}</div>
                            </td>
                            <td class="max-w-xs px-5 py-3">
                                <div class="line-clamp-3 text-xs text-blue-900/70 dark:text-zinc-400">{{ $profile->promotion_plan }}</div>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap font-mono">{{ $profile->code ?? '-' }}</td>
                            <td class="px-5 py-3">{{ $stats['orders'][$profile->id] ?? 0 }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ number_format($stats['points'][$profile->id] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $profile->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$profile->status->color()" size="sm">{{ $profile->status->label() }}</flux:badge>
                                @if ($profile->status_note)
                                    <div class="mt-1 max-w-[14rem] text-xs text-zinc-500">{{ $profile->status_note }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    @if ($profile->status === \App\Enums\AffiliateStatus::Pending || $profile->status === \App\Enums\AffiliateStatus::Rejected)
                                        <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $profile->id }})" title="Setujui" aria-label="Setujui" />
                                    @endif

                                    @if ($profile->status === \App\Enums\AffiliateStatus::Pending)
                                        <flux:button size="sm" variant="danger" icon="x-mark" wire:click="openNote({{ $profile->id }}, 'reject')" title="Tolak" aria-label="Tolak" />
                                    @endif

                                    @if ($profile->status === \App\Enums\AffiliateStatus::Approved)
                                        <flux:button size="sm" icon="no-symbol" wire:click="openNote({{ $profile->id }}, 'suspend')" title="Tangguhkan" aria-label="Tangguhkan" />
                                    @endif

                                    @if ($profile->status === \App\Enums\AffiliateStatus::Suspended)
                                        <flux:button size="sm" icon="arrow-path" wire:click="reinstate({{ $profile->id }})" title="Aktifkan kembali" aria-label="Aktifkan kembali" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-zinc-500">Tidak ada data affiliate.</td>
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

    <flux:modal name="affiliate-note" class="w-full md:w-[28rem]">
        <form wire:submit="submitNote" class="space-y-5" novalidate>
            <div>
                <flux:heading size="lg">
                    @if ($noteAction === 'suspend')
                        Tangguhkan affiliate
                    @elseif ($noteAction === 'reject-code')
                        Tolak pengajuan kode
                    @else
                        Tolak pengajuan
                    @endif
                </flux:heading>
                <flux:text class="mt-2">Alasan ini akan terlihat oleh pemilik akun.</flux:text>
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