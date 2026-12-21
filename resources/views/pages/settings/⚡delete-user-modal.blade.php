<?php

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Hapus akun pengguna yang sedang masuk.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        /** @var User $user */
        $user = Auth::user();

        // Riwayat pesanan harus tetap tersimpan sebagai catatan penjualan.
        if ($user->orders()->exists()) {
            $this->addError('password', 'Akun tidak dapat dihapus karena memiliki riwayat pesanan. Hubungi admin toko jika Anda membutuhkan bantuan.');

            return;
        }

        // Jangan sampai toko kehilangan admin terakhirnya.
        if ($user->isAdmin() && User::where('role', UserRole::Admin)->count() <= 1) {
            $this->addError('password', 'Akun ini adalah satu-satunya admin, sehingga tidak dapat dihapus.');

            return;
        }

         // Keluar dulu, baru hapus. Logout menyimpan ulang token "ingat saya"
        // milik user; jika dilakukan setelah delete(), baris user dibuat lagi.
        $logout();

        $user->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">Yakin ingin menghapus akun Anda?</flux:heading>

            <flux:subheading>
                Setelah akun dihapus, seluruh data akun, alamat, dan keranjang Anda akan dihapus permanen. Akun yang sudah memiliki riwayat pesanan tidak dapat dihapus. Masukkan password Anda untuk melanjutkan.
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">Batal</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                Hapus akun
            </flux:button>
        </div>
    </form>
</flux:modal>