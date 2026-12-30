<?php

use App\Models\Voucher;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Voucher')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public string $code = '';
    public string $type = 'percent';
    public string $value = '';
    public string $min_purchase = '0';
    public string $max_discount = '';
    public string $quota = '';
    public string $per_user_limit = '1';
    public string $starts_on = '';
    public string $ends_on = '';
    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Voucher>
     */
    #[Computed]
    public function vouchers(): LengthAwarePaginator
    {
        $keyword = trim($this->search);

        return Voucher::query()
            ->when($keyword !== '', fn ($query) => $query->where('code', 'like', '%'.$keyword.'%'))
            ->latest('id')
            ->paginate(10);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $used = $this->editingId ? (int) Voucher::query()->whereKey($this->editingId)->value('used_count') : 0;

        $endRules = ['nullable', 'date_format:Y-m-d'];

        if (filled($this->starts_on)) {
            $endRules[] = 'after_or_equal:starts_on';
        }

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('vouchers', 'code')->ignore($this->editingId),
            ],
            'type' => ['required', Rule::in([Voucher::TYPE_PERCENT, Voucher::TYPE_FIXED])],
            'value' => [
                'required',
                'integer',
                'min:1',
                'max:999999999',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->type === Voucher::TYPE_PERCENT && (int) $value > 100) {
                        $fail('Diskon persen maksimal 100%.');
                    }
                },
            ],
            'min_purchase' => ['required', 'integer', 'min:0', 'max:999999999'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'quota' => ['nullable', 'integer', 'min:'.max(1, $used), 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => $endRules,
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'code' => 'kode voucher',
            'type' => 'jenis',
            'value' => 'besar diskon',
            'min_purchase' => 'minimal belanja',
            'max_discount' => 'batas potongan',
            'quota' => 'kuota',
            'per_user_limit' => 'batas per pelanggan',
            'starts_on' => 'tanggal mulai',
            'ends_on' => 'tanggal selesai',
        ];
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'value', 'max_discount', 'quota', 'starts_on', 'ends_on']);
        $this->type = 'percent';
        $this->min_purchase = '0';
        $this->per_user_limit = '1';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function create(): void
    {
        $this->resetForm();

        Flux::modal('voucher-form')->show();
    }

    public function edit(int $id): void
    {
        $voucher = Voucher::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $voucher->id;
        $this->code = $voucher->code;
        $this->type = $voucher->type;
        $this->value = (string) $voucher->value;
        $this->min_purchase = (string) $voucher->min_purchase;
        $this->max_discount = $voucher->max_discount === null ? '' : (string) $voucher->max_discount;
        $this->quota = $voucher->quota === null ? '' : (string) $voucher->quota;
        $this->per_user_limit = $voucher->per_user_limit === null ? '' : (string) $voucher->per_user_limit;
        $this->starts_on = $voucher->starts_on === null ? '' : substr($voucher->starts_on, 0, 10);
        $this->ends_on = $voucher->ends_on === null ? '' : substr($voucher->ends_on, 0, 10);
        $this->is_active = $voucher->is_active;

        Flux::modal('voucher-form')->show();
    }

    public function save(): void
    {
        $this->code = Voucher::normalize($this->code);

        $this->validate();

        $data = [
            'code' => $this->code,
            'type' => $this->type,
            'value' => (int) $this->value,
            'min_purchase' => (int) $this->min_purchase,
            'max_discount' => $this->type === Voucher::TYPE_PERCENT && filled($this->max_discount) ? (int) $this->max_discount : null,
            'quota' => filled($this->quota) ? (int) $this->quota : null,
            'per_user_limit' => filled($this->per_user_limit) ? (int) $this->per_user_limit : null,
            'starts_on' => filled($this->starts_on) ? $this->starts_on : null,
            'ends_on' => filled($this->ends_on) ? $this->ends_on : null,
            'is_active' => $this->is_active,
        ];

        $voucher = $this->editingId ? Voucher::findOrFail($this->editingId) : new Voucher();
        $voucher->fill($data)->save();

        Flux::modal('voucher-form')->close();
        Flux::toast(variant: 'success', text: $this->editingId ? 'Voucher diperbarui.' : 'Voucher ditambahkan.');

        $this->resetForm();
    }

    public function toggle(int $id): void
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->update(['is_active' => ! $voucher->is_active]);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = Voucher::findOrFail($id)->id;

        Flux::modal('delete-voucher')->show();
    }

    public function delete(): void
    {
        if ($this->deletingId !== null) {
            // Pesanan lama tetap menyimpan kode dan nominal potongannya.
            Voucher::query()->whereKey($this->deletingId)->delete();
        }

        $this->deletingId = null;

        Flux::modal('delete-voucher')->close();
        Flux::toast(variant: 'success', text: 'Voucher dihapus.');
    }
}; ?>

<section class="w-full">
    {{-- Bar cari + tambah: menempel di bawah header biru saat halaman digulir di HP --}}
    <div class="sticky top-[4.5rem] z-[4] mb-4 flex items-center gap-3 rounded-xl border border-blue-100 bg-white p-3 shadow-sm lg:static lg:shadow-none dark:border-zinc-700 dark:bg-zinc-900">
        <div class="min-w-0 flex-1 sm:max-w-72 sm:flex-none">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Cari kode voucher..."
            />
        </div>

        <flux:text class="hidden sm:ms-auto sm:block">{{ $this->vouchers->total() }} voucher</flux:text>

        <div class="shrink-0 sm:hidden">
            <flux:button variant="primary" icon="plus" wire:click="create" title="Tambah Voucher" aria-label="Tambah Voucher" />
        </div>

        <div class="hidden shrink-0 sm:block">
            <flux:button variant="primary" icon="plus" wire:click="create">Tambah Voucher</flux:button>
        </div>
    </div>

    <x-admin.panel title="Voucher" description="Kode potongan harga yang bisa dipakai pelanggan saat checkout." :flush="true">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50/60 text-xs uppercase tracking-wide text-blue-900/70 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Kode</th>
                        <th class="px-5 py-3 font-medium">Potongan</th>
                        <th class="px-5 py-3 font-medium">Min. belanja</th>
                        <th class="px-5 py-3 font-medium">Terpakai</th>
                        <th class="px-5 py-3 font-medium">Berlaku</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-100 dark:divide-zinc-700">
                    @forelse ($this->vouchers as $voucher)
                        @php
                            $status = $voucher->statusLabel();
                            $color = match ($status) {
                                'Aktif' => 'green',
                                'Belum mulai' => 'blue',
                                default => 'zinc',
                            };
                        @endphp
                        <tr wire:key="voucher-{{ $voucher->id }}">
                            <td class="px-5 py-3 font-semibold whitespace-nowrap text-blue-950 dark:text-white">{{ $voucher->code }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $voucher->discountText() }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($voucher->min_purchase) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $voucher->used_count }} / {{ $voucher->quota ?? 'tanpa batas' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $voucher->periodText() }}</td>
                            <td class="px-5 py-3 whitespace-nowrap"><flux:badge :color="$color">{{ $status }}</flux:badge></td>
                            <td class="px-5 py-3 text-end whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button
                                        size="sm"
                                        :icon="$voucher->is_active ? 'pause' : 'play'"
                                        wire:click="toggle({{ $voucher->id }})"
                                        :title="$voucher->is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                        :aria-label="$voucher->is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                    />
                                    <flux:button size="sm" icon="pencil-square" wire:click="edit({{ $voucher->id }})" title="Edit" aria-label="Edit" />
                                    <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete({{ $voucher->id }})" title="Hapus" aria-label="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-zinc-500">Belum ada voucher.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->vouchers->hasPages())
            <div class="border-t border-blue-100 px-5 py-3 dark:border-zinc-700">{{ $this->vouchers->links() }}</div>
        @endif
    </x-admin.panel>

    <flux:modal name="voucher-form" class="w-full md:w-[34rem]">
        <form wire:submit="save" class="space-y-5" novalidate>
            <flux:heading size="lg">{{ $editingId ? 'Edit Voucher' : 'Tambah Voucher' }}</flux:heading>

            <flux:input wire:model="code" label="Kode voucher" type="text" placeholder="Contoh: HEMAT10" class="uppercase" autocomplete="off" />

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Jenis potongan</flux:label>
                    <x-admin.select wire:model.live="type">
                        <option value="percent">Persen (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </x-admin.select>
                    <flux:error name="type" />
                </flux:field>

                <flux:input wire:model="value" :label="$type === 'percent' ? 'Besar diskon (%)' : 'Potongan (Rp)'" type="number" inputmode="numeric" min="1" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="min_purchase" label="Minimal belanja (Rp)" type="number" inputmode="numeric" min="0" />

                @if ($type === 'percent')
                    <flux:input wire:model="max_discount" label="Batas potongan (Rp, opsional)" type="number" inputmode="numeric" min="1" />
                @endif
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="quota" label="Kuota total (opsional)" type="number" inputmode="numeric" min="1" />
                <flux:input wire:model="per_user_limit" label="Batas per pelanggan (opsional)" type="number" inputmode="numeric" min="1" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="starts_on" label="Mulai tanggal (opsional)" type="date" />
                <flux:input wire:model="ends_on" label="Sampai tanggal (opsional)" type="date" />
            </div>

            <flux:text class="text-xs">
                Kosongkan kuota atau batas per pelanggan untuk tanpa batas. Tanggal dihitung menurut WIB, dan tanggal selesai berlaku sampai akhir harinya.
                Voucher dihitung dari subtotal setelah diskon produk.
            </flux:text>

            <flux:checkbox wire:model="is_active" label="Voucher aktif" />

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-voucher" class="w-full md:w-96">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Hapus voucher?</flux:heading>
                <flux:text class="mt-2">Kode ini tidak bisa dipakai lagi. Pesanan lama tetap menyimpan kode dan potongannya.</flux:text>
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="delete">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</section>