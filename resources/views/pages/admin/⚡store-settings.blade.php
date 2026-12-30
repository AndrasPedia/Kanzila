<?php

use App\Support\StoreSettings;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Layout('layouts.admin')] #[Title('Pengaturan Toko')] class extends Component {
    use WithFileUploads;

    public string $name = '';

    public ?TemporaryUploadedFile $logo = null;

    public ?TemporaryUploadedFile $heroImage = null;

    public string $commissionRate = '0';

    public string $referralDiscountRate = '0';

    public string $affiliatePointRate = '0';

    public bool $promoEnabled = true;

    public string $promoText = '';

    public string $promoLink = '';

    public string $footerAbout = '';

    public string $footerEmail = '';

    public string $footerPhone = '';

    public string $footerAddress = '';

    public string $footerCopyright = '';

    public function mount(): void
    {
        $this->name = StoreSettings::name();

        $this->commissionRate = StoreSettings::formatPercent(StoreSettings::commissionRate(), '.');
        $this->referralDiscountRate = StoreSettings::formatPercent(StoreSettings::referralDiscountRate(), '.');
        $this->affiliatePointRate = StoreSettings::formatPercent(StoreSettings::affiliatePointRate(), '.');

        $this->promoEnabled = StoreSettings::promoEnabled();
        $this->promoText = StoreSettings::promoText();
        $this->promoLink = StoreSettings::get('promo_link') ?? '';

        $this->footerAbout = StoreSettings::footerAbout();
        $this->footerEmail = StoreSettings::get('footer_email') ?? '';
        $this->footerPhone = StoreSettings::get('footer_phone') ?? '';
        $this->footerAddress = StoreSettings::get('footer_address') ?? '';
        $this->footerCopyright = StoreSettings::get('footer_copyright') ?? '';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'heroImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'commissionRate' => ['nullable', 'numeric', 'min:0', 'max:50', 'decimal:0,2'],
            'referralDiscountRate' => ['nullable', 'numeric', 'min:0', 'max:20', 'decimal:0,2'],
            'affiliatePointRate' => ['nullable', 'numeric', 'min:0', 'max:50', 'decimal:0,2'],
            'promoEnabled' => ['boolean'],
            'promoText' => [Rule::requiredIf(fn () => $this->promoEnabled), 'nullable', 'string', 'max:150'],
            // Hanya http/https, supaya tautan berbahaya seperti javascript: ditolak.
            'promoLink' => ['nullable', 'url:http,https', 'max:255'],
            'footerAbout' => ['nullable', 'string', 'max:300'],
            'footerEmail' => ['nullable', 'email', 'max:100'],
            'footerPhone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'footerAddress' => ['nullable', 'string', 'max:200'],
            'footerCopyright' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nama toko',
            'logo' => 'logo',
            'heroImage' => 'gambar beranda',
            'commissionRate' => 'komisi',
            'referralDiscountRate' => 'diskon referral',
            'affiliatePointRate' => 'poin affiliate',
            'promoText' => 'teks promo',
            'promoLink' => 'tautan promo',
            'footerAbout' => 'deskripsi toko',
            'footerEmail' => 'email',
            'footerPhone' => 'telepon',
            'footerAddress' => 'alamat',
            'footerCopyright' => 'teks hak cipta',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'footerPhone.regex' => 'Telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'promoLink.url' => 'Tautan promo harus diawali http:// atau https://.',
            'commissionRate.decimal' => 'Komisi maksimal dua angka di belakang koma.',
            'commissionRate.max' => 'Komisi maksimal 50%.',
            'referralDiscountRate.decimal' => 'Diskon referral maksimal dua angka di belakang koma.',
            'referralDiscountRate.max' => 'Diskon referral maksimal 20%.',
            'affiliatePointRate.decimal' => 'Poin affiliate maksimal dua angka di belakang koma.',
            'affiliatePointRate.max' => 'Poin affiliate maksimal 50%.',
        ];
    }

    #[Computed]
    public function logoUrl(): ?string
    {
        return StoreSettings::logoUrl();
    }

    #[Computed]
    public function heroImageUrl(): ?string
    {
        return StoreSettings::heroImageUrl();
    }

    public function updatedLogo(): void
    {
        $this->validateOnly('logo');
    }

    public function updatedHeroImage(): void
    {
        $this->validateOnly('heroImage');
    }

    /**
     * Persentase boleh diketik dengan koma (2,5); disimpan sebagai titik.
     */
    private function normalizeRate(string $value): string
    {
        return str_replace(',', '.', trim($value));
    }

    private function storeRate(string $value): string
    {
        return $value === '' ? '0' : (string) (float) $value;
    }

    public function save(): void
    {
        $this->commissionRate = $this->normalizeRate($this->commissionRate);
        $this->referralDiscountRate = $this->normalizeRate($this->referralDiscountRate);
        $this->affiliatePointRate = $this->normalizeRate($this->affiliatePointRate);

        $this->validate();

        $path = StoreSettings::logoPath();
        $heroPath = StoreSettings::heroImagePath();

        $newLogo = null;
        $newHero = null;

        if ($this->logo) {
            $newLogo = $this->logo->store('store', 'public');

            if ($newLogo === false) {
                $this->addError('logo', 'Logo gagal disimpan. Coba lagi.');

                return;
            }
        }

        if ($this->heroImage) {
            $newHero = $this->heroImage->store('store', 'public');

            if ($newHero === false) {
                if ($newLogo) {
                    Storage::disk('public')->delete($newLogo);
                }

                $this->addError('heroImage', 'Gambar beranda gagal disimpan. Coba lagi.');

                return;
            }
        }

        if ($newLogo) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            $path = $newLogo;
        }

        if ($newHero) {
            if ($heroPath) {
                Storage::disk('public')->delete($heroPath);
            }

            $heroPath = $newHero;
        }

        $clean = fn (string $value): ?string => filled(trim($value)) ? trim($value) : null;

        StoreSettings::put([
            'store_name' => trim($this->name),
            'store_logo' => $path,
            'hero_image' => $heroPath,
            'commission_rate' => $this->storeRate($this->commissionRate),
            'referral_discount_rate' => $this->storeRate($this->referralDiscountRate),
            'affiliate_point_rate' => $this->storeRate($this->affiliatePointRate),
            'promo_enabled' => $this->promoEnabled ? '1' : '0',
            'promo_text' => $clean($this->promoText),
            'promo_link' => $clean($this->promoLink),
            'footer_about' => $clean($this->footerAbout),
            'footer_email' => $clean($this->footerEmail),
            'footer_phone' => $clean($this->footerPhone),
            'footer_address' => $clean($this->footerAddress),
            'footer_copyright' => $clean($this->footerCopyright),
        ]);

        $this->reset(['logo', 'heroImage']);

        Flux::toast(variant: 'success', text: 'Pengaturan toko disimpan.');

        // Muat ulang agar layout (sidebar, judul tab) memakai nama dan logo baru.
        $this->redirectRoute('admin.store', navigate: true);
    }

    public function removeLogo(): void
    {
        $path = StoreSettings::logoPath();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        StoreSettings::put(['store_logo' => null]);

        $this->reset('logo');

        Flux::toast(variant: 'success', text: 'Logo toko dihapus.');

        $this->redirectRoute('admin.store', navigate: true);
    }

    public function removeHeroImage(): void
    {
        $path = StoreSettings::heroImagePath();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        StoreSettings::put(['hero_image' => null]);

        $this->reset('heroImage');

        Flux::toast(variant: 'success', text: 'Gambar beranda dihapus.');

        $this->redirectRoute('admin.store', navigate: true);
    }
}; ?>

<section class="w-full max-w-2xl">
    <form wire:submit="save" novalidate class="space-y-6">
        <x-admin.panel title="Identitas toko" description="Nama dan logo tampil di toko, checkout, dashboard, dan judul tab browser.">
            <div class="mt-5 space-y-6">
                <flux:input wire:model.live.debounce.300ms="name" label="Nama toko" type="text" maxlength="60" />

                <div>
                    <flux:label>Logo toko</flux:label>

                    <div class="mt-2 flex items-center gap-4">
                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-blue-100 bg-white dark:border-zinc-700">
                            @if ($logo && ! $errors->has('logo'))
                                <img src="{{ $logo->temporaryUrl() }}" alt="Pratinjau logo" class="size-full object-contain">
                            @elseif ($this->logoUrl)
                                <img src="{{ $this->logoUrl }}" alt="Logo toko saat ini" class="size-full object-contain">
                            @else
                                <flux:icon name="photo" class="size-8 text-blue-300" />
                            @endif
                        </div>

                        <div class="space-y-2">
                            <input
                                type="file"
                                wire:model="logo"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-sm text-blue-900/80 file:me-3 file:rounded-full file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-blue-800 hover:file:bg-blue-100 dark:text-zinc-300"
                            >

                            <p class="text-xs text-blue-900/60 dark:text-zinc-400">JPG, PNG, atau WebP, maksimal 2 MB. Bentuk persegi paling cocok.</p>

                            @if ($this->logoUrl)
                                <button
                                    type="button"
                                    wire:click="removeLogo"
                                    wire:confirm="Hapus logo toko?"
                                    class="text-sm font-medium text-red-600 hover:underline"
                                >
                                    Hapus logo
                                </button>
                            @endif
                        </div>
                    </div>

                    <div wire:loading wire:target="logo" class="mt-2 text-sm text-blue-900/60">Mengunggah...</div>

                    <flux:error name="logo" />
                </div>

                <div class="rounded-xl bg-blue-50 p-4 dark:bg-zinc-800">
                    <div class="mb-2 text-xs font-medium uppercase tracking-wider text-blue-900/60 dark:text-zinc-400">Pratinjau</div>

                    <div class="flex items-center gap-2">
                        @if ($logo && ! $errors->has('logo'))
                            <img src="{{ $logo->temporaryUrl() }}" alt="" class="size-8 rounded-md object-contain">
                        @elseif ($this->logoUrl)
                            <img src="{{ $this->logoUrl }}" alt="" class="size-8 rounded-md object-contain">
                        @endif

                        <span class="text-xl font-bold tracking-tight text-blue-800 dark:text-blue-400">{{ filled($name) ? $name : '...' }}</span>
                    </div>
                </div>
            </div>
        </x-admin.panel>

        <x-admin.panel title="Gambar beranda" description="Gambar di kotak kanan bagian atas beranda toko. Bila kosong, tampil ilustrasi bawaan.">
            <div class="mt-5 space-y-4">
                <div class="relative aspect-[5/4] w-full max-w-sm overflow-hidden rounded-t-[5rem] rounded-b-2xl border border-blue-100 bg-blue-50 dark:border-zinc-700 dark:bg-zinc-800">
                    @if ($heroImage && ! $errors->has('heroImage'))
                        <img src="{{ $heroImage->temporaryUrl() }}" alt="Pratinjau gambar beranda" class="size-full object-cover">
                    @elseif ($this->heroImageUrl)
                        <img src="{{ $this->heroImageUrl }}" alt="Gambar beranda saat ini" class="size-full object-cover">
                    @else
                        <div class="flex size-full items-center justify-center">
                            <flux:icon name="photo" class="size-10 text-blue-300" />
                        </div>
                    @endif
                </div>

                <div class="space-y-2">
                    <input
                        type="file"
                        wire:model="heroImage"
                        accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-sm text-blue-900/80 file:me-3 file:rounded-full file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-blue-800 hover:file:bg-blue-100 dark:text-zinc-300"
                    >

                    <p class="text-xs text-blue-900/60 dark:text-zinc-400">
                        JPG, PNG, atau WebP, maksimal 2 MB. Perbandingan 5:4 (misalnya 1000x800 px) paling pas;
                        gambar lain akan dipotong di tepinya. Klik Simpan untuk menerapkan.
                    </p>

                    @if ($this->heroImageUrl)
                        <button
                            type="button"
                            wire:click="removeHeroImage"
                            wire:confirm="Hapus gambar beranda?"
                            class="text-sm font-medium text-red-600 hover:underline"
                        >
                            Hapus gambar
                        </button>
                    @endif
                </div>

                <div wire:loading wire:target="heroImage" class="text-sm text-blue-900/60">Mengunggah...</div>

                <flux:error name="heroImage" />
            </div>
        </x-admin.panel>

        <x-admin.panel title="Komisi penjual" description="Potongan untuk toko dari setiap pesanan penjual yang sudah Selesai. Pesanan toko sendiri tidak dikenai komisi.">
            <div class="mt-5 space-y-3">
                <flux:input
                    wire:model="commissionRate"
                    label="Persentase komisi (%)"
                    type="text"
                    inputmode="decimal"
                    placeholder="0"
                    class:input="max-w-40"
                />

                <p class="text-xs text-blue-900/60 dark:text-zinc-400">
                    Isi 0 untuk tanpa komisi, maksimal 50, boleh dua angka di belakang koma (misalnya 2,5).
                    Dihitung dari total pesanan setelah voucher. Perubahan hanya berlaku untuk pesanan yang selesai sesudahnya;
                    pesanan yang sudah selesai tetap memakai persentase saat itu.
                </p>
            </div>
        </x-admin.panel>

        <x-admin.panel title="Affiliate" description="Kode referral buatan affiliate: pembeli yang memakainya mendapat diskon, dan affiliate mendapat poin.">
            <div class="mt-5 space-y-5">
                <div class="space-y-2">
                    <flux:input
                        wire:model="referralDiscountRate"
                        label="Diskon untuk pembeli (%)"
                        type="text"
                        inputmode="decimal"
                        placeholder="0"
                        class:input="max-w-40"
                    />

                    <p class="text-xs text-blue-900/60 dark:text-zinc-400">
                        Dipotong dari total pesanan setelah voucher. Maksimal 20, isi 0 bila pembeli tidak perlu mendapat diskon.
                        Diskon ditanggung toko yang menjual barangnya, seperti voucher.
                    </p>
                </div>

                <div class="space-y-2">
                    <flux:input
                        wire:model="affiliatePointRate"
                        label="Poin untuk affiliate (% dari total pesanan)"
                        type="text"
                        inputmode="decimal"
                        placeholder="0"
                        class:input="max-w-40"
                    />

                    <p class="text-xs text-blue-900/60 dark:text-zinc-400">
                        Maksimal 50. Poin masuk saat pesanan Selesai, 1 poin setara Rp 1. Pesanan yang sudah selesai tetap memakai persentase saat itu.
                    </p>
                </div>
            </div>
        </x-admin.panel>

        <x-admin.panel title="Bar promo" description="Bar tipis di bagian paling atas toko.">
            <div class="mt-5 space-y-5">
                <flux:checkbox wire:model.live="promoEnabled" label="Tampilkan bar promo" />

                <flux:input wire:model.live.debounce.300ms="promoText" label="Teks promo" type="text" maxlength="150" :disabled="! $promoEnabled" />

                <flux:input
                    wire:model="promoLink"
                    label="Tautan (opsional)"
                    type="url"
                    placeholder="https://..."
                    :disabled="! $promoEnabled"
                />

                <div class="overflow-hidden rounded-xl border border-blue-100 dark:border-zinc-700">
                    @if ($promoEnabled && filled($promoText))
                        <div class="bg-blue-950 px-4 py-2 text-center text-xs text-white">{{ $promoText }}</div>
                    @else
                        <div class="bg-blue-50 px-4 py-2 text-center text-xs text-blue-900/60 dark:bg-zinc-800">Bar promo tidak ditampilkan</div>
                    @endif
                </div>
            </div>
        </x-admin.panel>

        <x-admin.panel title="Footer" description="Teks di bagian bawah toko. Kolom kontak yang kosong tidak ditampilkan.">
            <div class="mt-5 space-y-5">
                <flux:textarea wire:model="footerAbout" label="Deskripsi toko" rows="3" />

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <flux:input wire:model="footerEmail" label="Email" type="email" placeholder="halo@tokomu.com" />
                    <flux:input wire:model="footerPhone" label="Telepon" type="text" placeholder="+62 812 3456 7890" />
                </div>

                <flux:textarea wire:model="footerAddress" label="Alamat" rows="2" />

                <flux:input
                    wire:model="footerCopyright"
                    label="Teks hak cipta (opsional)"
                    type="text"
                    placeholder="Kosongkan untuk memakai teks bawaan"
                />
            </div>
        </x-admin.panel>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="save,logo,heroImage"
            class="inline-flex items-center rounded-full bg-blue-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
        >
            Simpan
        </button>
    </form>
</section>