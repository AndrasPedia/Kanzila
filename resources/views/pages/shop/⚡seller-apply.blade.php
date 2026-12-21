<?php

use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Services\SellerService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Jadi Penjual')] class extends Component {
    public string $store_name = '';
    public string $description = '';
    public string $phone = '';

    public function mount(): void
    {
        $profile = $this->profile;

        // Pengajuan yang ditolak diisi ulang supaya mudah diperbaiki.
        if ($profile?->status === SellerStatus::Rejected) {
            $this->store_name = $profile->store_name;
            $this->description = $profile->description;
            $this->phone = $profile->phone;
        }
    }

    #[Computed]
    public function profile(): ?SellerProfile
    {
        return SellerProfile::query()->where('user_id', Auth::id())->first();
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
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $taken = SellerProfile::query()
                        ->whereRaw('lower(store_name) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($this->profile, fn ($query, $own) => $query->whereKeyNot($own->id))
                        ->exists();

                    if ($taken) {
                        $fail('Nama toko ini sudah dipakai.');
                    }
                },
            ],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s\-]{8,20}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'store_name' => 'nama toko',
            'description' => 'deskripsi toko',
            'phone' => 'nomor telepon',
        ];
    }

    public function submit(): void
    {
        $validated = $this->validate();

        try {
            app(SellerService::class)->apply(Auth::user(), $validated);
        } catch (\InvalidArgumentException $e) {
            unset($this->profile);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->profile);
        $this->reset(['store_name', 'description', 'phone']);

        Flux::toast(variant: 'success', text: 'Pengajuan terkirim. Admin akan meninjaunya.');
    }
}; ?>

<div class="max-w-2xl space-y-6">
    @php($profile = $this->profile)

    @if ($profile?->status === \App\Enums\SellerStatus::Pending)
        <x-admin.panel title="Pengajuanmu sedang ditinjau" description="Admin akan memeriksa pengajuanmu. Kamu bisa menghubungi admin lewat Chat Penjual.">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Nama toko</dt>
                    <dd class="font-medium text-blue-950 dark:text-white">{{ $profile->store_name }}</dd>
                </div>
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Diajukan</dt>
                    <dd class="text-blue-950 dark:text-white">{{ $profile->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>
        </x-admin.panel>
    @elseif ($profile?->status === \App\Enums\SellerStatus::Approved)
        <x-admin.panel title="Kamu sudah menjadi penjual" description="Toko {{ $profile->store_name }} sudah aktif.">
            <a
                href="{{ route('seller.dashboard') }}"
                wire:navigate
                class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Buka Toko Saya
            </a>
        </x-admin.panel>
    @elseif ($profile?->status === \App\Enums\SellerStatus::Suspended)
        <x-admin.panel title="Akun penjualmu ditangguhkan" description="Kamu tidak bisa berjualan untuk sementara.">
            <p class="text-sm text-blue-950 dark:text-white">Alasan: {{ $profile->status_note }}</p>
            <a href="{{ route('chat') }}" wire:navigate class="mt-4 inline-block text-sm font-medium text-blue-700 hover:underline">Hubungi admin lewat Chat</a>
        </x-admin.panel>
    @else
        @if ($profile?->status === \App\Enums\SellerStatus::Rejected)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                <div class="font-semibold">Pengajuan sebelumnya ditolak</div>
                <div class="mt-1">Alasan: {{ $profile->status_note }}</div>
                <div class="mt-1">Perbaiki data di bawah, lalu kirim ulang.</div>
            </div>
        @endif

        <x-admin.panel title="Ajukan jadi penjual" description="Isi data tokomu. Admin akan meninjau pengajuan sebelum kamu bisa berjualan.">
            <form wire:submit="submit" class="space-y-5" novalidate>
                <flux:input wire:model="store_name" label="Nama toko" type="text" placeholder="Contoh: Toko Maju Jaya" autocomplete="off" />

                <flux:textarea wire:model="description" label="Deskripsi toko" rows="5" placeholder="Ceritakan apa yang kamu jual (minimal 20 karakter)" />

                <flux:input wire:model="phone" label="Nomor telepon toko" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" />

                <flux:text class="text-xs">
                    Produk yang kamu tambahkan nanti akan ditinjau admin sebelum tampil di toko.
                </flux:text>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="rounded-full bg-blue-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="submit">Kirim Pengajuan</span>
                    <span wire:loading wire:target="submit">Mengirim...</span>
                </button>
            </form>
        </x-admin.panel>
    @endif
</div>