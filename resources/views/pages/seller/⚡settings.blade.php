<?php

use App\Models\SellerProfile;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.seller')] #[Title('Pengaturan Toko')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public int $profileId;

    #[Locked]
    public string $slug = '';

    #[Locked]
    public ?string $currentLogoUrl = null;

    public string $store_name = '';
    public string $phone = '';
    public string $description = '';
    public $logo = null;

    public function mount(): void
    {
        $profile = SellerProfile::query()->where('user_id', Auth::id())->firstOrFail();

        $this->profileId = $profile->id;
        $this->slug = $profile->slug;
        $this->currentLogoUrl = $profile->logoUrl();
        $this->store_name = $profile->store_name;
        $this->phone = (string) $profile->phone;
        $this->description = (string) $profile->description;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'store_name' => [
                'required',
                'string',
                'min:3',
                'max:60',
                Rule::unique('seller_profiles', 'store_name')->ignore($this->profileId),
            ],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'store_name' => 'nama toko',
            'phone' => 'nomor telepon',
            'description' => 'deskripsi',
            'logo' => 'logo',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'store_name.unique' => 'Nama toko ini sudah dipakai toko lain.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda + atau -, 8 sampai 20 karakter.',
        ];
    }

    public function updatedLogo(): void
    {
        $this->validateOnly('logo');
    }

    public function save(): void
    {
        // Akses penjual dicek ulang di sini, karena halaman bisa terbuka lebih lama dari status penjualnya.
        abort_unless(Auth::user()?->isSeller(), 403);

        $this->store_name = trim($this->store_name);
        $this->phone = trim($this->phone);
        $this->description = trim($this->description);

        $validated = $this->validate();

        $profile = SellerProfile::query()
            ->where('user_id', Auth::id())
            ->whereKey($this->profileId)
            ->firstOrFail();

        $oldLogo = $profile->logo_path;

        $data = [
            'store_name' => $validated['store_name'],
            'phone' => $validated['phone'],
            'description' => $validated['description'],
        ];

        if ($this->logo) {
            $data['logo_path'] = $this->logo->store('sellers', 'public');
        }

        $profile->forceFill($data)->save();

        if ($this->logo && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        $this->logo = null;
        $this->currentLogoUrl = $profile->logoUrl();

        Flux::toast(variant: 'success', text: 'Pengaturan toko disimpan.');
    }

    public function removeLogo(): void
    {
        abort_unless(Auth::user()?->isSeller(), 403);

        $profile = SellerProfile::query()
            ->where('user_id', Auth::id())
            ->whereKey($this->profileId)
            ->firstOrFail();

        if ($profile->logo_path) {
            Storage::disk('public')->delete($profile->logo_path);
            $profile->forceFill(['logo_path' => null])->save();
        }

        $this->logo = null;
        $this->currentLogoUrl = null;

        Flux::toast(variant: 'success', text: 'Logo dihapus.');
    }
}; ?>

<section class="w-full max-w-2xl">
    <form wire:submit="save" novalidate>
        <x-admin.panel title="Profil Toko" description="Nama, logo, dan deskripsi ini tampil di halaman tokomu.">
            <div class="space-y-6">
                {{-- Logo --}}
                <div class="flex items-center gap-4">
                    <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 text-3xl font-bold text-blue-800 dark:bg-zinc-700 dark:text-white">
                        @if ($logo && ! $errors->has('logo'))
                            <img src="{{ $logo->temporaryUrl() }}" alt="Pratinjau logo" class="size-full object-cover">
                        @elseif ($currentLogoUrl)
                            <img src="{{ $currentLogoUrl }}" alt="Logo toko saat ini" class="size-full object-cover">
                        @else
                            <span aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($store_name) ?: '?', 0, 1)) }}</span>
                        @endif
                    </div>

                    <div class="min-w-0 space-y-2">
                        <input
                            type="file"
                            wire:model="logo"
                            accept="image/png,image/jpeg,image/webp"
                            class="block w-full text-sm text-zinc-600 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
                        >
                        <flux:text class="text-xs">JPG, PNG, atau WebP. Maksimal 2 MB. Paling bagus berbentuk persegi.</flux:text>
                        <div wire:loading wire:target="logo" class="text-sm text-zinc-500">Mengunggah...</div>
                        <flux:error name="logo" />

                        @if ($currentLogoUrl && ! $logo)
                            <button type="button" wire:click="removeLogo" wire:confirm="Hapus logo toko?" class="text-sm font-medium text-red-600 hover:underline">
                                Hapus logo
                            </button>
                        @endif
                    </div>
                </div>

                <flux:input wire:model="store_name" label="Nama toko" type="text" maxlength="60" />

                <flux:input wire:model="phone" label="Nomor telepon" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" />

                <flux:textarea wire:model="description" label="Deskripsi toko" rows="6" />

                <div class="flex flex-wrap items-center gap-3">
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
                    <flux:button :href="route('seller.dashboard')" wire:navigate>Kembali</flux:button>
                    <a href="{{ route('store.show', $slug) }}" class="text-sm font-medium text-blue-700 hover:underline sm:ms-auto">Lihat halaman toko &rarr;</a>
                </div>
            </div>
        </x-admin.panel>
    </form>
</section>