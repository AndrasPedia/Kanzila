<?php

use App\Enums\UserRole;
use App\Enums\OrderStatus;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('Detail Pengguna')] class extends Component {
    #[Locked]
    public int $userId;

    public string $name = '';
    public string $email = '';
    public string $role = '';

    public function mount(User $user): void
    {
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
    }

    #[Computed]
    public function user(): User
    {
        return User::withCount(['orders', 'addresses'])->findOrFail($this->userId);
    }

    #[Computed]
    public function isSelf(): bool
    {
        return $this->userId === auth()->id();
    }

    #[Computed]
    public function totalSpent(): int
    {
        return (int) $this->user->orders()
            ->where('status', OrderStatus::Completed->value)
            ->sum('total_amount');
    }

    #[Computed]
    public function recentOrders()
    {
        return $this->user->orders()->latest()->limit(5)->get();
    }

    public function save(): void
    {
        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($validated['role']);
        $user = User::findOrFail($this->userId);

        // Admin tidak boleh mengubah role akunnya sendiri.
        if ($this->isSelf && $newRole !== $user->role) {
            $this->addError('role', 'Anda tidak dapat mengubah role akun Anda sendiri.');
            $this->role = $user->role->value;

            return;
        }

        $user->name = trim($validated['name']);
        $user->email = $validated['email'];
        $user->role = $newRole;
        $user->save();

        unset($this->user);

        Flux::toast(variant: 'success', text: 'Data pengguna berhasil diperbarui.');
    }

    public function deleteUser(): void
    {
        $user = User::withCount('orders')->findOrFail($this->userId);

        if ($this->isSelf) {
            Flux::modal('delete-user')->close();
            Flux::toast(variant: 'danger', text: 'Anda tidak dapat menghapus akun Anda sendiri.');

            return;
        }

        if ($user->orders_count > 0) {
            Flux::modal('delete-user')->close();
            Flux::toast(variant: 'danger', text: 'Pengguna yang sudah memiliki pesanan tidak dapat dihapus.');

            return;
        }

        $name = $user->name;
        $user->delete();

        Flux::toast(variant: 'success', text: 'Pengguna "'.$name.'" berhasil dihapus.');

        $this->redirectRoute('admin.users.index', navigate: true);
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <flux:avatar size="lg" :name="$this->user->name" :initials="$this->user->initials()" />

            <div>
                <flux:heading size="lg">{{ $this->user->name }}</flux:heading>
                <flux:text>{{ $this->user->email }}</flux:text>
            </div>

            <flux:badge :color="$this->user->role->color()">{{ $this->user->role->label() }}</flux:badge>
        </div>

        <flux:button icon="arrow-left" :href="route('admin.users.index')" wire:navigate>Kembali</flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Jumlah Pesanan" :value="$this->user->orders_count" icon="shopping-bag" />
        <x-admin.stat-card label="Total Belanja (Selesai)" :value="\App\Support\Rupiah::format($this->totalSpent)" icon="banknotes" />
        <x-admin.stat-card label="Alamat Tersimpan" :value="$this->user->addresses_count" icon="map-pin" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-admin.panel title="Data Akun" description="Terdaftar pada {{ $this->user->created_at->format('d/m/Y H:i') }}.">
                <form wire:submit="save" class="space-y-6" novalidate>
                    <flux:input wire:model="name" label="Nama" type="text" />
                    <flux:input wire:model="email" label="Email" type="email" />

                    <flux:field>
                        <flux:label>Role</flux:label>
                        <x-admin.select wire:model="role" :disabled="$this->isSelf">
                            @foreach (\App\Enums\UserRole::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </x-admin.select>
                        @if ($this->isSelf)
                            <flux:text class="text-xs">Role akun Anda sendiri tidak dapat diubah.</flux:text>
                        @endif
                        <flux:error name="role" />
                    </flux:field>

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                        Simpan Perubahan
                    </flux:button>
                </form>
            </x-admin.panel>

            <x-admin.panel title="Pesanan Terbaru" flush>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">No. Pesanan</th>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Total</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($this->recentOrders as $order)
                                <tr wire:key="order-{{ $order->id }}">
                                    <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">{{ $order->order_number }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ $order->created_at->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                    <td class="px-5 py-3">
                                        <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                    </td>
                                    <td class="px-5 py-3 text-end">
                                        <flux:button size="sm" :href="route('admin.orders.show', $order)" wire:navigate>Detail</flux:button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-zinc-500">Belum ada pesanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.panel>
        </div>

        <div>
            <x-admin.panel title="Hapus Pengguna">
                @if ($this->isSelf)
                    <flux:text>Anda tidak dapat menghapus akun Anda sendiri.</flux:text>
                @elseif ($this->user->orders_count > 0)
                    <flux:text>Pengguna ini sudah memiliki pesanan, sehingga akunnya tidak dapat dihapus.</flux:text>
                @else
                    <flux:text>Akun beserta alamat dan keranjangnya akan dihapus permanen.</flux:text>

                    <flux:modal.trigger name="delete-user">
                        <flux:button variant="danger" icon="trash" class="mt-4 w-full">Hapus Pengguna</flux:button>
                    </flux:modal.trigger>
                @endif
            </x-admin.panel>
        </div>
    </div>

    <flux:modal name="delete-user" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus pengguna?</flux:heading>
                <flux:text class="mt-2">
                    <p>Akun <strong>{{ $this->user->name }}</strong> akan dihapus permanen dan tidak dapat dipulihkan.</p>
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="deleteUser" wire:loading.attr="disabled" wire:target="deleteUser">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>