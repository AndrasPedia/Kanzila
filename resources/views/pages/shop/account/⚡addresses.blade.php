<?php

use App\Concerns\AddressValidationRules;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Alamat Saya')] class extends Component {
    use AddressValidationRules;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public string $label = '';
    public string $recipient_name = '';
    public string $phone = '';
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $postal_code = '';
    public bool $is_default = false;

    #[Computed]
    public function addresses(): Collection
    {
        return Auth::user()->addresses()->orderByDesc('is_default')->latest('id')->get();
    }

    /**
     * Apakah alamat yang sedang diedit adalah alamat utama?
     */
    #[Computed]
    public function editingIsDefault(): bool
    {
        return $this->editingId !== null
            && (bool) Auth::user()->addresses()->whereKey($this->editingId)->value('is_default');
    }

    protected function rules(): array
    {
        return [
            ...$this->addressRules(),
            'label' => ['required', 'string', 'max:50'],
            'is_default' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->recipient_name = Auth::user()->name;

        Flux::modal('address-form')->show();
    }

    public function edit(int $id): void
    {
        $saved = Auth::user()->addresses()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $saved->id;
        $this->label = $saved->label;
        $this->recipient_name = $saved->recipient_name;
        $this->phone = $saved->phone;
        $this->address = $saved->address;
        $this->city = $saved->city;
        $this->province = $saved->province;
        $this->postal_code = $saved->postal_code;
        $this->is_default = $saved->is_default;

        Flux::modal('address-form')->show();
    }

    public function save(): void
    {
        $validated = $this->validate();
        $user = Auth::user();

        try {
            DB::transaction(function () use ($validated, $user) {
                $data = collect($validated)
                    ->except('is_default')
                    ->map(fn ($value) => trim($value))
                    ->all();

                $saved = $this->editingId
                    ? $user->addresses()->lockForUpdate()->findOrFail($this->editingId)
                    : null;

                // Alamat pertama dan alamat utama yang sedang diedit tetap menjadi alamat utama.
                $makeDefault = $validated['is_default']
                    || ! $user->addresses()->exists()
                    || ($saved?->is_default ?? false);

                if ($makeDefault) {
                    $user->addresses()->update(['is_default' => false]);
                }

                $data['is_default'] = $makeDefault;

                if ($saved) {
                    $saved->update($data);
                } else {
                    $user->addresses()->create($data);
                }
            });
        } catch (ModelNotFoundException) {
            Flux::modal('address-form')->close();
            Flux::toast(variant: 'danger', text: 'Alamat tidak ditemukan.');

            return;
        }

        $message = $this->editingId ? 'Alamat berhasil diperbarui.' : 'Alamat berhasil ditambahkan.';

        $this->resetForm();
        Flux::modal('address-form')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function setDefault(int $id): void
    {
        $user = Auth::user();

        try {
            DB::transaction(function () use ($user, $id) {
                $target = $user->addresses()->lockForUpdate()->findOrFail($id);

                $user->addresses()->update(['is_default' => false]);
                $target->update(['is_default' => true]);
            });
        } catch (ModelNotFoundException) {
            Flux::toast(variant: 'danger', text: 'Alamat tidak ditemukan.');

            return;
        }

        Flux::toast(variant: 'success', text: 'Alamat utama diperbarui.');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = Auth::user()->addresses()->findOrFail($id)->id;

        Flux::modal('delete-address')->show();
    }

    public function delete(): void
    {
        $user = Auth::user();
        $saved = $this->deletingId ? $user->addresses()->find($this->deletingId) : null;

        if ($saved) {
            DB::transaction(function () use ($user, $saved) {
                $wasDefault = $saved->is_default;

                $saved->delete();

                // Jika alamat utama dihapus, alamat terbaru berikutnya menjadi utama.
                if ($wasDefault) {
                    $user->addresses()->latest('id')->first()?->update(['is_default' => true]);
                }
            });

            Flux::toast(variant: 'success', text: 'Alamat berhasil dihapus.');
        }

        $this->deletingId = null;
        Flux::modal('delete-address')->close();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'label', 'recipient_name', 'phone', 'address', 'city', 'province', 'postal_code', 'is_default']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-blue-900/70 dark:text-zinc-400">Simpan alamat agar checkout lebih cepat.</p>

        <button
            type="button"
            wire:click="create"
            class="inline-flex items-center gap-2 rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
        >
            <flux:icon name="plus" class="size-4" />
            Tambah Alamat
        </button>
    </div>

    <x-shop.account-nav />

    @if ($this->addresses->isEmpty())
        <div class="rounded-2xl border border-dashed border-blue-200 bg-white py-16 text-center dark:border-zinc-600 dark:bg-zinc-900">
            <flux:icon name="map-pin" class="mx-auto size-10 text-blue-300" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada alamat tersimpan</p>
            <p class="mt-1 text-sm text-blue-900/60 dark:text-zinc-400">Simpan alamat agar checkout lebih cepat.</p>
            <button
                type="button"
                wire:click="create"
                class="mt-4 inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Tambah Alamat
            </button>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($this->addresses as $saved)
                <div
                    wire:key="address-{{ $saved->id }}"
                    @class([
                        'flex flex-col rounded-2xl border bg-white p-5 shadow-xs dark:bg-zinc-900',
                        'border-blue-300 ring-1 ring-blue-200 dark:border-blue-500' => $saved->is_default,
                        'border-blue-100 dark:border-zinc-700' => ! $saved->is_default,
                    ])
                >
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-blue-950 dark:text-white">{{ $saved->label }}</span>
                        @if ($saved->is_default)
                            <flux:badge color="blue" size="sm">Utama</flux:badge>
                        @endif
                    </div>

                    <div class="mt-3 flex-1 space-y-1 text-sm">
                        <div class="font-medium text-blue-950 dark:text-white">{{ $saved->recipient_name }}</div>
                        <div>{{ $saved->phone }}</div>
                        <div class="text-blue-900/70 dark:text-zinc-400">
                            {{ $saved->address }}<br>
                            {{ $saved->city }}, {{ $saved->province }} {{ $saved->postal_code }}
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <flux:button size="sm" icon="pencil-square" wire:click="edit({{ $saved->id }})">Edit</flux:button>

                        @unless ($saved->is_default)
                            <flux:button size="sm" wire:click="setDefault({{ $saved->id }})">Jadikan Utama</flux:button>
                        @endunless

                        <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $saved->id }})">Hapus</flux:button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Form tambah dan edit alamat --}}
    <flux:modal name="address-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5" novalidate>
            <flux:heading size="lg">{{ $editingId ? 'Edit Alamat' : 'Tambah Alamat' }}</flux:heading>

            <flux:input wire:model="label" label="Label alamat" type="text" placeholder="Contoh: Rumah, Kantor" />

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="recipient_name" label="Nama penerima" type="text" />
                <flux:input wire:model="phone" label="Nomor telepon" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" />
            </div>

            <flux:textarea wire:model="address" label="Alamat lengkap" rows="3" />

            <div class="grid gap-5 sm:grid-cols-3">
                <flux:input wire:model="city" label="Kota / Kabupaten" type="text" />
                <flux:input wire:model="province" label="Provinsi" type="text" />
                <flux:input wire:model="postal_code" label="Kode pos" type="text" inputmode="numeric" maxlength="5" />
            </div>

            @if ($this->editingIsDefault)
                <flux:text class="text-sm">Ini adalah alamat utama Anda.</flux:text>
            @else
                <flux:checkbox wire:model="is_default" label="Jadikan alamat utama" />
            @endif

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                >
                    Simpan
                </button>
            </div>
        </form>
    </flux:modal>

    {{-- Konfirmasi hapus --}}
    <flux:modal name="delete-address" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus alamat?</flux:heading>
                <flux:text class="mt-2">Pesanan yang sudah dibuat dengan alamat ini tidak terpengaruh.</flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>