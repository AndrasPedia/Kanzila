<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Pengguna')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $keyword = trim($this->search);
        $role = UserRole::tryFrom($this->role);

        return User::query()
            ->withCount('orders')
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('name', 'like', '%'.$keyword.'%')
                        ->orWhere('email', 'like', '%'.$keyword.'%');
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->latest('id')
            ->paginate(10);
    }
}; ?>

<section class="w-full max-lg:[&_:has(.admin-sticky-filter)]:overflow-clip!">
    <x-admin.panel flush>
        {{-- Filter. HP: cari menempel di bawah header, sisanya ikut bergulir. sm ke atas: satu baris seperti semula. --}}
        <div class="max-sm:contents sm:flex sm:flex-wrap sm:items-center sm:gap-3 sm:border-b sm:border-zinc-200 sm:p-4 sm:dark:border-zinc-700">
            <div class="admin-sticky-filter flex items-center gap-2 border-b border-zinc-200 bg-white p-3 max-lg:sticky max-lg:top-[4.25rem] max-lg:z-[3] sm:contents dark:border-zinc-700 dark:bg-zinc-900">
                <div class="min-w-0 flex-1 sm:w-80 sm:flex-none">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Cari nama atau email..."
                    />
                </div>
            </div>

            <div class="flex flex-col gap-3 border-b border-zinc-200 p-3 sm:contents dark:border-zinc-700">
                <x-admin.select wire:model.live="role" class="sm:w-auto">
                    <option value="">Semua role</option>
                    @foreach (\App\Enums\UserRole::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-admin.select>

                <flux:text class="sm:ms-auto">{{ $this->users->total() }} pengguna</flux:text>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Pengguna</th>
                        <th class="px-5 py-3 font-medium">Role</th>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 font-medium">Terdaftar</th>
                        <th class="px-5 py-3 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <flux:avatar size="sm" :name="$user->name" :initials="$user->initials()" />

                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-zinc-900 dark:text-white">
                                            {{ $user->name }}
                                            @if ($user->id === auth()->id())
                                                <span class="text-xs font-normal text-zinc-500">(Anda)</span>
                                            @endif
                                        </div>
                                        <div class="truncate text-xs text-zinc-500">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <flux:badge :color="$user->role->color()" size="sm">{{ $user->role->label() }}</flux:badge>
                            </td>
                            <td class="px-5 py-3">{{ $user->orders_count }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $user->created_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-end">
                            <flux:button size="sm" icon="eye" :href="route('admin.users.show', $user)" wire:navigate title="Detail" aria-label="Detail" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-zinc-500">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->users->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $this->users->links() }}
            </div>
        @endif
    </x-admin.panel>
</section>