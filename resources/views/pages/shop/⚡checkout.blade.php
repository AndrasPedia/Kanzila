<?php

use App\Actions\Orders\PlaceOrder;
use App\Concerns\AddressValidationRules;
use App\Exceptions\ReferralException;
use App\Exceptions\VoucherException;
use App\Models\Address;
use App\Models\AffiliateProfile;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\ReferralService;
use App\Services\VoucherService;
use App\Support\ReferralLink;
use App\Support\StoreSettings;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.checkout')] #[Title('Checkout')] class extends Component {
    use AddressValidationRules;

    public string $selectedAddressId = '';
    public string $recipient_name = '';
    public string $phone = '';
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $postal_code = '';
    public string $notes = '';
    public bool $saveAddress = false;
    public string $label = 'Rumah';

    /** Isi kolom kode voucher yang sedang diketik. */
    public string $voucherInput = '';

    /** Kode voucher yang sudah dipakai; divalidasi ulang di server setiap render dan saat memesan. */
    #[Locked]
    public string $voucherCode = '';

    /** Isi kolom kode referral yang sedang diketik. */
    public string $referralInput = '';

    /** Kode referral yang sudah dipakai; divalidasi ulang di server setiap render dan saat memesan. */
    #[Locked]
    public string $referralCode = '';

    /** True bila checkout hanya untuk satu produk dari tombol "Beli Sekarang". */
    #[Locked]
    public bool $buyNow = false;
    
    /** Id item keranjang yang dipilih untuk checkout; null = semua isi keranjang. */
    #[Locked]
    public ?array $itemIds = null;

    public function mount(): void
    {
        $this->buyNow = request()->boolean('langsung') && is_array(session('buy_now'));
        
        $chosen = session('checkout_items');

        $this->itemIds = (! $this->buyNow && request()->boolean('pilih') && is_array($chosen))
            ? array_values(array_map('intval', $chosen))
            : null;

        if (! $this->buyNow) {
            session()->forget('buy_now');
        }

        if ($this->items->isEmpty()) {
            Flux::toast(variant: 'warning', text: $this->buyNow ? 'Produk ini sudah tidak tersedia.' : 'Keranjang Anda masih kosong.');
            $this->redirectRoute($this->buyNow ? 'products' : 'cart', navigate: true);

            return;
        }

        if ($this->items->contains(fn ($item) => $item->problem() !== null)) {
            Flux::toast(variant: 'warning', text: $this->buyNow ? 'Produk ini tidak bisa dibeli dengan jumlah tersebut. Periksa stok.' : 'Ada produk di keranjang yang perlu disesuaikan sebelum checkout.');
            $this->redirectRoute($this->buyNow ? 'products' : 'cart', navigate: true);

            return;
        }

        $user = Auth::user();
        $default = $user->addresses()->orderByDesc('is_default')->latest('id')->first();

        if ($default) {
            $this->selectedAddressId = (string) $default->id;
            $this->fillFrom($default);
        } else {
            $this->recipient_name = $user->name;
        }

        // TAUTAN REFERRAL: hapus baris ini dan method applyReferralFromLink() bila fitur tautan tidak dipakai.
        $this->applyReferralFromLink();
    }

    /**
     * TAUTAN REFERRAL: pakai kode dari tautan (?ref=) yang tersimpan di cookie.
     * Diam-diam: kode yang tidak berlaku (atau milik pembeli sendiri) diabaikan tanpa pesan.
     */
    private function applyReferralFromLink(): void
    {
        $code = ReferralLink::normalize(request()->cookie(ReferralLink::COOKIE));

        if ($code === null) {
            return;
        }

        try {
            app(ReferralService::class)->resolve($code, Auth::user());
        } catch (ReferralException) {
            return;
        }

        $this->referralCode = $code;
    }

    #[Computed]
    public function items(): Collection
    {
        if ($this->buyNow) {
            $data = session('buy_now');
            $product = is_array($data) ? Product::withTrashed()->with('seller')->find($data['product_id'] ?? 0) : null;

            if ($product === null) {
                return new Collection();
            }

            $line = new CartItem(['product_id' => $product->id, 'quantity' => (int) $data['quantity']]);
            $line->setRelation('product', $product);

            return new Collection([$line]);
        }

                $items = app(CartService::class)->items(Auth::user());

        if ($this->itemIds === null) {
            return $items;
        }

        return $items->filter(fn ($item) => in_array($item->id, $this->itemIds, true))->values();
    }

    /** Jumlah barang sebelum potongan voucher. */
    #[Computed]
    public function subtotal(): int
    {
        return (int) $this->items->sum(fn ($item) => $item->subtotal());
    }

    /**
     * Nilai barang per toko (kunci 0 = toko admin), sama dengan pengelompokan saat memesan.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function groupSubtotals(): array
    {
        return $this->items
            ->groupBy(fn ($item) => $item->product->seller_profile_id ?? 0)
            ->map(fn ($group) => (int) $group->sum(fn ($item) => $item->subtotal()))
            ->sortKeys()
            ->all();
    }

    /** Voucher yang sedang dipakai, atau null bila belum ada atau sudah tidak berlaku. */
    #[Computed]
    public function activeVoucher(): ?Voucher
    {
        if ($this->voucherCode === '') {
            return null;
        }

        try {
            return app(VoucherService::class)->resolve($this->voucherCode, Auth::user(), $this->subtotal);
        } catch (VoucherException) {
            return null;
        }
    }

    #[Computed]
    public function discount(): int
    {
        return $this->activeVoucher?->discountFor($this->subtotal) ?? 0;
    }

    /** Affiliate pemilik kode referral yang sedang dipakai, atau null bila belum ada atau sudah tidak berlaku. */
    #[Computed]
    public function activeAffiliate(): ?AffiliateProfile
    {
        if ($this->referralCode === '') {
            return null;
        }

        try {
            return app(ReferralService::class)->resolve($this->referralCode, Auth::user());
        } catch (ReferralException) {
            return null;
        }
    }

    /** Total diskon referral dari semua pesanan, dihitung persis seperti saat memesan. */
    #[Computed]
    public function referralDiscount(): int
    {
        if ($this->activeAffiliate === null) {
            return 0;
        }

        $allocated = $this->activeVoucher
            ? PlaceOrder::allocateDiscount($this->groupSubtotals, $this->discount)
            : array_fill_keys(array_keys($this->groupSubtotals), 0);

        return array_sum(PlaceOrder::referralDiscounts(
            $this->groupSubtotals,
            $allocated,
            StoreSettings::referralDiscountRate(),
        ));
    }

    #[Computed]
    public function total(): int
    {
        return $this->subtotal - $this->discount - $this->referralDiscount;
    }

    #[Computed]
    public function addresses(): Collection
    {
        return Auth::user()->addresses()->orderByDesc('is_default')->latest('id')->get();
    }

    public function applyVoucher(): void
    {
        $this->resetErrorBag('voucherInput');

        $code = Voucher::normalize($this->voucherInput);

        if ($code === '') {
            $this->addError('voucherInput', 'Masukkan kode voucher.');

            return;
        }

        try {
            app(VoucherService::class)->resolve($code, Auth::user(), $this->subtotal);
        } catch (VoucherException $e) {
            $this->addError('voucherInput', $e->getMessage());

            return;
        }

        $this->voucherCode = $code;
        $this->voucherInput = '';
        unset($this->activeVoucher, $this->discount, $this->referralDiscount, $this->total);

        Flux::toast(variant: 'success', text: 'Voucher dipakai.');
    }

    public function removeVoucher(): void
    {
        $this->voucherCode = '';
        unset($this->activeVoucher, $this->discount, $this->referralDiscount, $this->total);
    }

    public function applyReferral(): void
    {
        $this->resetErrorBag('referralInput');

        $code = AffiliateProfile::normalizeCode($this->referralInput);

        try {
            app(ReferralService::class)->resolve($code, Auth::user());
        } catch (ReferralException $e) {
            $this->addError('referralInput', $e->getMessage());

            return;
        }

        $this->referralCode = $code;
        $this->referralInput = '';
        unset($this->activeAffiliate, $this->referralDiscount, $this->total);

        Flux::toast(variant: 'success', text: 'Kode referral dipakai.');
    }

    public function removeReferral(): void
    {
        $this->referralCode = '';
        unset($this->activeAffiliate, $this->referralDiscount, $this->total);
    }

    public function updatedSelectedAddressId(string $value): void
    {
        $this->resetValidation();

        if ($value === '') {
            $this->reset(['phone', 'address', 'city', 'province', 'postal_code']);
            $this->recipient_name = Auth::user()->name;

            return;
        }

        $saved = Auth::user()->addresses()->find($value);

        if ($saved) {
            $this->saveAddress = false;
            $this->fillFrom($saved);
        }
    }

    private function fillFrom(Address $saved): void
    {
        $this->recipient_name = $saved->recipient_name;
        $this->phone = $saved->phone;
        $this->address = $saved->address;
        $this->city = $saved->city;
        $this->province = $saved->province;
        $this->postal_code = $saved->postal_code;
    }

    protected function rules(): array
    {
        return [
            ...$this->addressRules(),
            'notes' => ['nullable', 'string', 'max:500'],
            'saveAddress' => ['boolean'],
            'label' => [Rule::requiredIf($this->saveAddress && $this->selectedAddressId === ''), 'nullable', 'string', 'max:50'],
        ];
    }

    public function placeOrder(): void
    {
        $validated = $this->validate();

        // Kode referral yang tadinya berlaku tapi sudah tidak berlaku: jangan diam-diam memesan tanpa diskon.
        if ($this->referralCode !== '' && $this->activeAffiliate === null) {
            $this->referralCode = '';
            unset($this->activeAffiliate, $this->referralDiscount, $this->total);

            $message = 'Kode referral sudah tidak berlaku. Total pesananmu diperbarui, periksa lagi sebelum memesan.';
            $this->addError('referralInput', $message);
            Flux::toast(variant: 'danger', text: $message);

            return;
        }

        $user = Auth::user();

        try {
            $order = app(PlaceOrder::class)->handle($user, [
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'shipping_address' => trim($validated['address']),
                'city' => trim($validated['city']),
                'province' => trim($validated['province']),
                'postal_code' => $validated['postal_code'],
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ], $this->activeVoucher?->code, $this->activeAffiliate?->code, $this->buyNow ? session('buy_now') : null);
        } catch (VoucherException $e) {
            // Voucher gagal di detik terakhir (misalnya kuota baru habis): tetap di checkout.
            $this->voucherCode = '';
            unset($this->activeVoucher, $this->discount, $this->referralDiscount, $this->total);
            $this->addError('voucherInput', $e->getMessage());
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        } catch (ReferralException $e) {
            // Kode referral gagal di detik terakhir (misalnya affiliate baru ditangguhkan): tetap di checkout.
            $this->referralCode = '';
            unset($this->activeAffiliate, $this->referralDiscount, $this->total);
            $this->addError('referralInput', $e->getMessage());
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
            $this->redirectRoute($this->buyNow ? 'products' : 'cart', navigate: true);

            return;
        }

        if ($validated['saveAddress'] && $this->selectedAddressId === '') {
            $user->addresses()->create([
                'label' => trim($validated['label']),
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'address' => trim($validated['address']),
                'city' => trim($validated['city']),
                'province' => trim($validated['province']),
                'postal_code' => $validated['postal_code'],
                'is_default' => ! $user->addresses()->exists(),
            ]);
        }

        session()->forget('buy_now');

        $this->redirectRoute('checkout.success', $order, navigate: true);
    }
}; ?>

<div>
    <div class="mb-8">
        <h1 class="text-4xl font-bold tracking-tight text-blue-950 dark:text-white">Checkout</h1>
        <p class="mt-1 text-blue-900/70 dark:text-zinc-400">Lengkapi data di bawah untuk menyelesaikan pesananmu.</p>
    </div>

    <form wire:submit="placeOrder" novalidate>
        <div class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- 1. Kontak --}}
                <section class="rounded-2xl border border-blue-100 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex size-8 items-center justify-center rounded-full bg-blue-700 text-sm font-semibold text-white">1</span>
                        <h2 class="text-xl font-semibold text-blue-950 dark:text-white">Kontak</h2>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:input label="Email" type="email" value="{{ auth()->user()->email }}" readonly />
                        <flux:input wire:model="phone" label="Nomor telepon" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel" />
                    </div>
                </section>

                {{-- 2. Alamat pengiriman --}}
                <section class="rounded-2xl border border-blue-100 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex size-8 items-center justify-center rounded-full bg-blue-700 text-sm font-semibold text-white">2</span>
                        <h2 class="text-xl font-semibold text-blue-950 dark:text-white">Alamat pengiriman</h2>
                    </div>

                    <div class="space-y-5">
                        @if ($this->addresses->isNotEmpty())
                            <flux:field>
                                <flux:label>Alamat tersimpan</flux:label>
                                <x-admin.select wire:model.live="selectedAddressId">
                                    <option value="">Gunakan alamat baru</option>
                                    @foreach ($this->addresses as $saved)
                                        <option value="{{ $saved->id }}">{{ $saved->label }} - {{ $saved->recipient_name }}, {{ $saved->city }}</option>
                                    @endforeach
                                </x-admin.select>
                            </flux:field>
                        @endif

                        <flux:input wire:model="recipient_name" label="Nama penerima" type="text" placeholder="Nama lengkap" autocomplete="name" />

                        <flux:textarea wire:model="address" label="Alamat lengkap" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan" />

                        <div class="grid gap-5 sm:grid-cols-2">
                            <flux:input wire:model="province" label="Provinsi" type="text" />
                            <flux:input wire:model="city" label="Kota / Kabupaten" type="text" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <flux:input wire:model="postal_code" label="Kode pos" type="text" inputmode="numeric" maxlength="5" />
                            <flux:input wire:model="notes" label="Catatan untuk penjual (opsional)" type="text" placeholder="Contoh: titip di satpam" />
                        </div>

                        @if ($selectedAddressId === '')
                            <div class="space-y-3 border-t border-blue-100 pt-4 dark:border-zinc-700">
                                <flux:checkbox wire:model.live="saveAddress" label="Simpan alamat ini untuk pembelian berikutnya" />

                                @if ($saveAddress)
                                    <flux:input wire:model="label" label="Simpan sebagai" type="text" placeholder="Contoh: Rumah, Kantor" />
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                <p class="text-sm text-blue-900/60 dark:text-zinc-400">
                    Pesanan dibuat dengan status Pending. Pembayaran dan pengiriman dikonfirmasi oleh toko.
                </p>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="placeOrder"
                    class="w-full rounded-full bg-blue-700 px-6 py-3.5 text-base font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="placeOrder">Buat Pesanan</span>
                    <span wire:loading wire:target="placeOrder">Memproses...</span>
                </button>
            </div>

            {{-- Ringkasan --}}
            <aside class="rounded-3xl bg-blue-50 p-6 lg:sticky lg:top-6 dark:bg-zinc-800">
                <h2 class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white">Pesanan kamu</h2>

                <ul class="mt-5 space-y-4">
                    @foreach ($this->items as $item)
                        <li class="flex items-center gap-3" wire:key="line-{{ $item->product_id }}">
                            <div class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white dark:bg-zinc-700">
                                @if ($item->product->image_path)
                                    <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="size-full object-cover">
                                @else
                                    <flux:icon name="photo" class="size-6 text-blue-300" />
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="line-clamp-2 text-sm font-medium text-blue-950 dark:text-white">{{ $item->product->name }}</div>
                                <div class="text-xs text-blue-900/60 dark:text-zinc-400">{{ $item->quantity }} x <x-shop.price :product="$item->product" /></div>
                            </div>

                            <div class="whitespace-nowrap text-sm font-medium text-blue-950 dark:text-white">
                                {{ \App\Support\Rupiah::format($item->subtotal()) }}
                            </div>
                        </li>
                    @endforeach
                </ul>

                @php($storeCount = $this->items->pluck('product.seller_profile_id')->unique()->count())

                @if ($storeCount > 1)
                    <p class="mt-4 rounded-xl bg-white px-3 py-2 text-xs text-blue-900/70 dark:bg-zinc-700 dark:text-zinc-300">
                        Barangmu berasal dari {{ $storeCount }} toko, jadi akan dibuat {{ $storeCount }} pesanan terpisah.
                    </p>
                @endif

                <div class="mt-5 space-y-2 border-t border-blue-200/70 pt-4 text-sm dark:border-zinc-600">
                    <div class="flex justify-between">
                        <span class="text-blue-900/70 dark:text-zinc-400">Subtotal</span>
                        <span class="text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($this->subtotal) }}</span>
                    </div>
                </div>

                {{-- Voucher --}}
                <div class="mt-4 space-y-3 border-t border-blue-200/70 pt-4 text-sm dark:border-zinc-600">
                    @if ($this->activeVoucher)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2 dark:bg-zinc-700">
                            <div class="min-w-0">
                                <div class="font-semibold text-blue-950 dark:text-white">{{ $this->activeVoucher->code }}</div>
                                <div class="text-xs text-blue-900/60 dark:text-zinc-400">Voucher dipakai</div>
                            </div>
                            <button type="button" wire:click="removeVoucher" class="text-xs font-medium text-red-600 hover:underline">Hapus</button>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-blue-900/70 dark:text-zinc-400">Potongan voucher</span>
                            <span class="font-medium text-green-600">-{{ \App\Support\Rupiah::format($this->discount) }}</span>
                        </div>
                    @else
                        <div>
                            <div class="flex items-start gap-2">
                                <div class="min-w-0 flex-1">
                                    <flux:input
                                        wire:model="voucherInput"
                                        wire:keydown.enter.prevent="applyVoucher"
                                        type="text"
                                        placeholder="Kode voucher"
                                        autocomplete="off"
                                        class="uppercase"
                                    />
                                </div>
                                <button
                                    type="button"
                                    wire:click="applyVoucher"
                                    wire:loading.attr="disabled"
                                    wire:target="applyVoucher"
                                    class="rounded-full bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                                >Pakai</button>
                            </div>
                            <flux:error name="voucherInput" />
                        </div>
                    @endif
                </div>

                {{-- Kode referral --}}
                <div class="mt-4 space-y-3 border-t border-blue-200/70 pt-4 text-sm dark:border-zinc-600">
                    @if ($this->activeAffiliate)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2 dark:bg-zinc-700">
                            <div class="min-w-0">
                                <div class="font-semibold text-blue-950 dark:text-white">{{ $this->activeAffiliate->code }}</div>
                                <div class="text-xs text-blue-900/60 dark:text-zinc-400">Kode referral dipakai</div>
                            </div>
                            <button type="button" wire:click="removeReferral" class="text-xs font-medium text-red-600 hover:underline">Hapus</button>
                        </div>

                        @if ($this->referralDiscount > 0)
                            <div class="flex justify-between">
                                <span class="text-blue-900/70 dark:text-zinc-400">Diskon referral ({{ \App\Support\StoreSettings::formatPercent(\App\Support\StoreSettings::referralDiscountRate()) }}%)</span>
                                <span class="font-medium text-green-600">-{{ \App\Support\Rupiah::format($this->referralDiscount) }}</span>
                            </div>
                        @endif
                    @else
                        {{-- KODE MANUAL (mulai): hapus sampai "selesai" bila client hanya mau tautan --}}
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1">
                                <flux:input
                                    wire:model="referralInput"
                                    wire:keydown.enter.prevent="applyReferral"
                                    type="text"
                                    placeholder="Kode referral (opsional)"
                                    autocomplete="off"
                                    class="uppercase"
                                />
                            </div>
                            <button
                                type="button"
                                wire:click="applyReferral"
                                wire:loading.attr="disabled"
                                wire:target="applyReferral"
                                class="rounded-full bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                            >Pakai</button>
                        </div>
                        {{-- KODE MANUAL (selesai) --}}
                    @endif

                    <flux:error name="referralInput" />
                </div>

                <div class="mt-4 flex items-baseline justify-between border-t border-blue-200/70 pt-4 dark:border-zinc-600">
                    <span class="text-lg font-semibold text-blue-950 dark:text-white">Total</span>
                    <span class="text-2xl font-bold text-blue-950 dark:text-white">{{ \App\Support\Rupiah::format($this->total) }}</span>
                </div>

                @if ($this->buyNow)
                    <a href="{{ route('shop.product', $this->items->first()->product->slug) }}" wire:navigate class="mt-5 inline-block text-sm font-medium text-blue-700 hover:underline">&larr; Kembali ke produk</a>
                @else
                    <a href="{{ route('cart') }}" wire:navigate class="mt-5 inline-block text-sm font-medium text-blue-700 hover:underline">&larr; Kembali ke keranjang</a>
                @endif
            </aside>
        </div>
    </form>
</div>