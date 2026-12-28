<?php

use App\Enums\AffiliateCodeRequestStatus;
use App\Enums\OrderStatus;
use App\Models\AffiliateCodeRequest;
use App\Models\AffiliatePoint;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\Product;
use App\Services\AffiliateService;
use App\Support\StoreSettings;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.affiliate')] #[Title('Dashboard Affiliate')] class extends Component {
    use WithPagination;

    /** Kode yang sedang diketik untuk diajukan. */
    public string $code = '';

    /** TAUTAN PRODUK: kata kunci pencarian produk untuk membuat tautan. */
    public string $productSearch = '';

    #[Computed]
    public function profile(): AffiliateProfile
    {
        return AffiliateProfile::query()->where('user_id', Auth::id())->firstOrFail();
    }

    /** Pengajuan kode yang sedang menunggu admin, bila ada. */
    #[Computed]
    public function pendingRequest(): ?AffiliateCodeRequest
    {
        return AffiliateCodeRequest::query()
            ->where('affiliate_profile_id', $this->profile->id)
            ->where('status', AffiliateCodeRequestStatus::Pending->value)
            ->first();
    }

    /** Pengajuan terakhir bila ditolak dan belum ada pengajuan baru. */
    #[Computed]
    public function rejectedRequest(): ?AffiliateCodeRequest
    {
        $last = AffiliateCodeRequest::query()
            ->where('affiliate_profile_id', $this->profile->id)
            ->latest('id')
            ->first();

        return $last?->status === AffiliateCodeRequestStatus::Rejected ? $last : null;
    }

    /**
     * Poin dan pesanan lewat kode ini. "Bulan ini" menurut WIB.
     *
     * @return array{pointsTotal: int, pointsMonth: int, orders: int, waiting: int}
     */
    #[Computed]
    public function stats(): array
    {
        $id = $this->profile->id;
        $monthStart = now()->startOfMonth();

        $points = fn () => AffiliatePoint::query()->where('affiliate_profile_id', $id);
        $orders = fn () => Order::query()->where('affiliate_profile_id', $id);

        return [
            'pointsTotal' => (int) $points()->sum('points'),
            'pointsMonth' => (int) $points()->where('created_at', '>=', $monthStart)->sum('points'),
            'orders' => $orders()->where('status', '!=', OrderStatus::Cancelled->value)->count(),
            'waiting' => $orders()->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
            ])->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, AffiliatePoint>
     */
    #[Computed]
    public function history(): LengthAwarePaginator
    {
        return AffiliatePoint::query()
            ->where('affiliate_profile_id', $this->profile->id)
            ->latest('id')
            ->paginate(10);
    }

    /**
     * Pesanan yang memakai kodemu, terbaru dulu. Pembeli sengaja tidak ditampilkan.
     *
     * @return Collection<int, Order>
     */
    #[Computed]
    public function recentOrders(): Collection
    {
        return Order::query()
            ->where('affiliate_profile_id', $this->profile->id)
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    /**
     * Poin yang sudah masuk per pesanan, untuk kolom Poin di daftar pesanan.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function pointsByOrder(): array
    {
        return AffiliatePoint::query()
            ->where('affiliate_profile_id', $this->profile->id)
            ->whereIn('order_id', $this->recentOrders->pluck('id'))
            ->pluck('points', 'order_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    /**
     * TAUTAN PRODUK: produk yang tampil di toko dan cocok dengan kata kunci (minimal 2 huruf).
     *
     * @return Collection<int, Product>
     */
    #[Computed]
    public function productResults(): Collection
    {
        $term = trim($this->productSearch);

        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        return Product::query()
            ->active()
            ->where('name', 'like', $like)
            ->orderBy('name')
            ->limit(5)
            ->get();
    }

    /** Ajukan kode (pertama atau ganti kode); baru berlaku setelah admin menyetujui. */
    public function requestCode(): void
    {
        // Akses dicek ulang di sini, karena halaman bisa terbuka lebih lama dari status affiliate-nya.
        abort_unless(Auth::user()?->isAffiliate(), 403);

        $this->code = AffiliateProfile::normalizeCode($this->code);

        $this->validate(
            ['code' => ['required', 'string', 'regex:/^[A-Z0-9]{4,20}$/']],
            ['code.regex' => 'Kode hanya boleh huruf dan angka, 4 sampai 20 karakter.'],
            ['code' => 'kode'],
        );

        try {
            app(AffiliateService::class)->requestCode($this->profile, $this->code);
        } catch (\InvalidArgumentException $e) {
            $this->addError('code', $e->getMessage());

            return;
        }

        $this->reset('code');
        unset($this->pendingRequest, $this->rejectedRequest);

        Flux::toast(variant: 'success', text: 'Pengajuan kode dikirim. Menunggu persetujuan admin.');
    }

    public function cancelRequest(): void
    {
        abort_unless(Auth::user()?->isAffiliate(), 403);

        $request = $this->pendingRequest;

        if ($request === null) {
            return;
        }

        try {
            app(AffiliateService::class)->cancelCode($request);
        } catch (\InvalidArgumentException $e) {
            unset($this->pendingRequest, $this->rejectedRequest, $this->profile);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->pendingRequest, $this->rejectedRequest);

        Flux::toast(variant: 'success', text: 'Pengajuan dibatalkan.');
    }
}; ?>

<div class="space-y-6">
    @php($profile = $this->profile)
    @php($stats = $this->stats)
    @php($format = fn (int $number): string => number_format($number, 0, ',', '.'))

    {{-- Ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Total poin</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $format($stats['pointsTotal']) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">1 poin = Rp 1</div>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Poin bulan ini</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $format($stats['pointsMonth']) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">dari pesanan selesai</div>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Pesanan lewat kodemu</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $format($stats['orders']) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">tanpa yang dibatalkan</div>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="text-sm text-blue-900/70 dark:text-zinc-400">Menunggu selesai</div>
            <div class="mt-2 text-3xl font-bold text-blue-950 dark:text-white">{{ $format($stats['waiting']) }}</div>
            <div class="mt-1 text-xs text-blue-900/60 dark:text-zinc-500">poin masuk saat pesanan selesai</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Riwayat poin --}}
            <x-admin.panel title="Riwayat poin" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Pesanan</th>
                                <th class="px-5 py-3 font-medium">Nilai pesanan</th>
                                <th class="px-5 py-3 font-medium">Persen</th>
                                <th class="px-5 py-3 font-medium text-end">Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                            @forelse ($this->history as $entry)
                                <tr wire:key="point-{{ $entry->id }}">
                                    <td class="px-5 py-3 whitespace-nowrap">{{ $entry->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $entry->order_number }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($entry->order_total) }}</td>
                                    <td class="px-5 py-3">{{ StoreSettings::formatPercent($entry->rate) }}%</td>
                                    <td class="px-5 py-3 text-end font-semibold text-green-600">+{{ $format($entry->points) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Belum ada poin. Poin masuk saat pesanan yang memakai kodemu selesai.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->history->hasPages())
                    <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                        {{ $this->history->links() }}
                    </div>
                @endif
            </x-admin.panel>

            {{-- Pesanan dengan kodemu --}}
            <x-admin.panel title="Pesanan dengan kodemu" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Nomor</th>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Total</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-end">Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                            @forelse ($this->recentOrders as $order)
                                <tr wire:key="order-{{ $order->id }}">
                                    <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ $order->created_at?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                    <td class="px-5 py-3">
                                        <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                    </td>
                                    <td class="px-5 py-3 text-end">
                                        @if (isset($this->pointsByOrder[$order->id]))
                                            <span class="font-semibold text-green-600">+{{ $format($this->pointsByOrder[$order->id]) }}</span>
                                        @else
                                            <span class="text-zinc-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Belum ada pesanan yang memakai kodemu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.panel>
        </div>

        <div class="space-y-6">
            {{-- Kode referral --}}
            <x-admin.panel title="Kode referral" description="Bagikan kode ini ke calon pembeli.">
                @if ($profile->code)
                    <div
                        x-data="{ copied: false }"
                        class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-blue-50 p-4 dark:bg-zinc-800"
                    >
                        <span class="text-2xl font-bold tracking-widest text-blue-950 dark:text-white">{{ $profile->code }}</span>

                        <button
                            type="button"
                            x-on:click="navigator.clipboard.writeText(@js($profile->code)); copied = true; setTimeout(() => copied = false, 2000)"
                            class="ms-auto inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-medium text-blue-900 transition hover:bg-blue-100 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        >
                            <flux:icon name="clipboard-document" class="size-4" />
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                @else
                    <p class="mt-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        Kamu belum punya kode aktif. Ajukan satu di bawah, admin akan menyetujuinya.
                    </p>
                @endif

                {{-- TAUTAN REFERRAL: hapus blok ini bila fitur tautan tidak dipakai --}}
                @if ($profile->code)
                    @php($referralUrl = \App\Support\ReferralLink::url($profile->code))

                    <div x-data="{ copied: false }" class="mt-4 rounded-2xl bg-blue-50 p-4 dark:bg-zinc-800">
                        <div class="text-xs font-medium text-blue-900/70 dark:text-zinc-400">Tautan referral</div>
                        <div class="mt-1 break-all text-sm font-medium text-blue-950 dark:text-white">{{ $referralUrl }}</div>

                        <button
                            type="button"
                            x-on:click="navigator.clipboard.writeText(@js($referralUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                            class="mt-3 inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-medium text-blue-900 transition hover:bg-blue-100 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                        >
                            <flux:icon name="clipboard-document" class="size-4" />
                            <span x-text="copied ? 'Tautan tersalin' : 'Salin tautan'">Salin tautan</span>
                        </button>

                        <p class="mt-3 text-xs text-blue-900/60 dark:text-zinc-400">
                            Siapa pun yang membuka tautan ini otomatis memakai kodemu di checkout selama {{ \App\Support\ReferralLink::DAYS }} hari.
                        </p>
                    </div>
                @endif
                {{-- /TAUTAN REFERRAL --}}

                {{-- Pengajuan kode: kode baru atau ganti kode, menunggu persetujuan admin --}}
                @if ($pending = $this->pendingRequest)
                    <div class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <div class="font-semibold">Menunggu persetujuan admin</div>
                        <div class="mt-1">
                            Kode yang diajukan:
                            <span class="font-mono font-bold tracking-wider">{{ $pending->code }}</span>
                        </div>
                        <div class="mt-1 text-xs">
                            Diajukan {{ $pending->created_at?->format('d/m/Y H:i') }}.
                            @if ($profile->code)
                                Kode lama tetap berlaku sampai pengajuan disetujui.
                            @endif
                        </div>

                        <button
                            type="button"
                            wire:click="cancelRequest"
                            wire:loading.attr="disabled"
                            wire:target="cancelRequest"
                            class="mt-3 text-xs font-medium underline disabled:opacity-60"
                        >Batalkan pengajuan</button>
                    </div>
                @else
                    @if ($rejected = $this->rejectedRequest)
                        <div class="mt-6 rounded-2xl bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950/40 dark:text-red-300">
                            Pengajuan kode <span class="font-mono font-bold">{{ $rejected->code }}</span> ditolak.
                            @if ($rejected->status_note)
                                <div class="mt-1 text-xs">Alasan: {{ $rejected->status_note }}</div>
                            @endif
                        </div>
                    @endif

                    <form wire:submit="requestCode" class="mt-6 space-y-3" novalidate>
                        <flux:input
                            wire:model="code"
                            :label="$profile->code ? 'Ajukan kode baru' : 'Ajukan kode'"
                            type="text"
                            maxlength="20"
                            placeholder="Contoh: HEMAT10"
                            autocomplete="off"
                            class="uppercase"
                        />

                        <p class="text-xs text-blue-900/60 dark:text-zinc-400">
                            4 sampai 20 huruf atau angka, tanpa spasi. Kode baru berlaku setelah disetujui admin.
                            @if ($profile->code)
                                Sampai saat itu kode lama tetap berlaku.
                            @endif
                        </p>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="requestCode"
                            class="rounded-full bg-blue-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                        >
                            Kirim pengajuan
                        </button>
                    </form>
                @endif
            </x-admin.panel>

            {{-- TAUTAN PRODUK: hapus blok ini bila fitur tautan tidak dipakai --}}
            @if ($profile->code)
                <x-admin.panel title="Tautan produk" description="Buat tautan yang langsung membuka satu produk.">
                    <div class="mt-4 space-y-3">
                        <flux:input
                            wire:model.live.debounce.300ms="productSearch"
                            type="search"
                            placeholder="Cari nama produk"
                            autocomplete="off"
                        />

                        @if (mb_strlen(trim($productSearch)) < 2)
                            <p class="text-xs text-blue-900/60 dark:text-zinc-400">Ketik minimal 2 huruf untuk mencari.</p>
                        @else
                            @forelse ($this->productResults as $product)
                                @php($productUrl = \App\Support\ReferralLink::productUrl($product, $profile->code))

                                <div
                                    wire:key="link-product-{{ $product->id }}"
                                    x-data="{ copied: false }"
                                    class="flex items-center gap-3 rounded-2xl bg-blue-50 p-3 dark:bg-zinc-800"
                                >
                                    <div class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white dark:bg-zinc-700">
                                        @if ($product->image_path)
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                                        @else
                                            <flux:icon name="photo" class="size-5 text-blue-300" />
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="line-clamp-2 text-sm font-medium text-blue-950 dark:text-white">{{ $product->name }}</div>
                                        <div class="text-xs text-blue-900/60 dark:text-zinc-400"><x-shop.price :product="$product" /></div>
                                    </div>

                                    <button
                                        type="button"
                                        x-on:click="navigator.clipboard.writeText(@js($productUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="shrink-0 rounded-full border border-blue-200 bg-white px-3 py-1.5 text-xs font-medium text-blue-900 transition hover:bg-blue-100 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                                    >
                                        <span x-text="copied ? 'Tersalin' : 'Salin tautan'">Salin tautan</span>
                                    </button>
                                </div>
                            @empty
                                <p class="text-xs text-blue-900/60 dark:text-zinc-400">Produk tidak ditemukan.</p>
                            @endforelse
                        @endif
                    </div>
                </x-admin.panel>
            @endif
            {{-- /TAUTAN PRODUK --}}

            {{-- Cara kerja --}}
            <x-admin.panel title="Cara kerja">
                <ol class="mt-3 list-decimal space-y-2 ps-5 text-sm text-blue-950 dark:text-white">
                    <li>Bagikan kode referralmu ke teman atau pengikutmu.</li>
                    <li>
                        Pembeli memasukkannya saat checkout
                        @if (StoreSettings::referralDiscountRate() > 0)
                            dan mendapat diskon {{ StoreSettings::formatPercent(StoreSettings::referralDiscountRate()) }}%.
                        @else
                            .
                        @endif
                    </li>
                    <li>
                        Saat pesanan mereka selesai, kamu mendapat
                        @if (StoreSettings::affiliatePointRate() > 0)
                            {{ StoreSettings::formatPercent(StoreSettings::affiliatePointRate()) }}% dari total pesanan sebagai poin.
                        @else
                            poin.
                        @endif
                    </li>
                </ol>
            </x-admin.panel>
        </div>
    </div>
</div>