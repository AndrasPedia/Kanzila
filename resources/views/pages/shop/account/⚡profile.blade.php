<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.user')] #[Title('Akun Saya')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        // Email baru harus diverifikasi ulang (perilaku bawaan starter kit).
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: 'Profil berhasil diperbarui.');
    }

    public function updatePassword(): void
    {
        $validated = $this->validate([
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ]);

        Auth::user()->update(['password' => $validated['password']]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        Flux::toast(variant: 'success', text: 'Kata sandi berhasil diubah.');
    }
}; ?>

<div>

    <x-shop.account-nav />

    <div class="max-w-2xl space-y-6">
        <x-admin.panel title="Data Akun" description="Perbarui nama dan alamat email Anda.">
            <form wire:submit="updateProfile" class="space-y-5" novalidate>
                <flux:input wire:model="name" label="Nama" type="text" autocomplete="name" />
                <flux:input wire:model="email" label="Email" type="email" autocomplete="email" />

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="updateProfile">
                    Simpan Perubahan
                </flux:button>
            </form>
        </x-admin.panel>

        <x-admin.panel title="Ubah Kata Sandi" description="Gunakan kata sandi yang kuat dan tidak dipakai di tempat lain.">
            <form wire:submit="updatePassword" class="space-y-5" novalidate>
                <flux:input wire:model="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" viewable />
                <flux:input wire:model="password" label="Kata sandi baru" type="password" autocomplete="new-password" viewable />
                <flux:input wire:model="password_confirmation" label="Konfirmasi kata sandi baru" type="password" autocomplete="new-password" viewable />

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="updatePassword">
                    Ubah Kata Sandi
                </flux:button>
            </form>
        </x-admin.panel>

        <flux:text class="text-sm">
            Butuh autentikasi dua langkah, passkey, atau pengaturan tampilan?
            <flux:link :href="route('profile.edit')" wire:navigate>Buka pengaturan lanjutan</flux:link>.
        </flux:text>
    </div>
</div>