<?php

use App\Enums\AffiliateStatus;
use App\Models\AffiliateProfile;
use App\Services\AffiliateService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Jadi Affiliate')] class extends Component {
    public string $phone = '';
    public string $promotion_plan = '';

    public function mount(): void
    {
        $profile = $this->profile;

        // Pengajuan yang ditolak diisi ulang supaya mudah diperbaiki.
        if ($profile?->status === AffiliateStatus::Rejected) {
            $this->phone = $profile->phone;
            $this->promotion_plan = $profile->promotion_plan;
        }
    }

    #[Computed]
    public function profile(): ?AffiliateProfile
    {
        return AffiliateProfile::query()->where('user_id', Auth::id())->first();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^[0-9+\s\-]{8,20}$/'],
            'promotion_plan' => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'phone' => 'nomor telepon',
            'promotion_plan' => 'rencana promosi',
        ];
    }

    public function submit(): void
    {
        $validated = $this->validate();

        try {
            app(AffiliateService::class)->apply(Auth::user(), $validated);
        } catch (\InvalidArgumentException $e) {
            unset($this->profile);
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->profile);
        $this->reset(['phone', 'promotion_plan']);

        Flux::toast(variant: 'success', text: 'Pengajuan terkirim. Admin akan meninjaunya.');
    }
}; ?>

<div class="max-w-2xl space-y-6">
    @php($profile = $this->profile)

    @if ($profile?->status === \App\Enums\AffiliateStatus::Pending)
        <x-admin.panel title="Pengajuanmu sedang ditinjau" description="Admin akan memeriksa pengajuanmu. Kamu bisa menghubungi admin lewat Chat Penjual.">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Diajukan</dt>
                    <dd class="text-blue-950 dark:text-white">{{ $profile->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-blue-900/60 dark:text-zinc-400">Rencana promosi</dt>
                    <dd class="whitespace-pre-line text-blue-950 dark:text-white">{{ $profile->promotion_plan }}</dd>
                </div>
            </dl>
        </x-admin.panel>
    @elseif ($profile?->status === \App\Enums\AffiliateStatus::Approved)
        <x-admin.panel title="Kamu sudah menjadi affiliate" description="Buat kode referralmu dan bagikan ke calon pembeli.">
            <a
                href="{{ route('affiliate.dashboard') }}"
                wire:navigate
                class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Buka Dashboard Affiliate
            </a>
        </x-admin.panel>
    @elseif ($profile?->status === \App\Enums\AffiliateStatus::Suspended)
        <x-admin.panel title="Akun affiliate-mu ditangguhkan" description="Kamu tidak bisa memakai kode referral untuk sementara.">
            <p class="text-sm text-blue-950 dark:text-white">Alasan: {{ $profile->status_note }}</p>
            <a href="{{ route('chat') }}" wire:navigate class="mt-4 inline-block text-sm font-medium text-blue-700 hover:underline">Hubungi admin lewat Chat</a>
        </x-admin.panel>
    @else
        @if ($profile?->status === \App\Enums\AffiliateStatus::Rejected)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                <div class="font-semibold">Pengajuan sebelumnya ditolak</div>
                <div class="mt-1">Alasan: {{ $profile->status_note }}</div>
                <div class="mt-1">Perbaiki data di bawah, lalu kirim ulang.</div>
            </div>
        @endif

        <x-admin.panel title="Ajukan jadi affiliate" description="Bagikan kode referralmu, dapatkan poin dari setiap pesanan yang memakai kodemu. Admin akan meninjau pengajuan lebih dulu.">
            <form wire:submit="submit" class="space-y-5" novalidate>
                <flux:input wire:model="phone" label="Nomor telepon" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" />

                <flux:textarea
                    wire:model="promotion_plan"
                    label="Rencana promosi"
                    rows="5"
                    placeholder="Ceritakan di mana dan bagaimana kamu akan membagikan kodemu, misalnya akun media sosial atau komunitas (minimal 20 karakter)"
                />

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