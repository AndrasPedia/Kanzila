<?php

use App\Notifications\BuyerNotification;
use App\Notifications\SellerNotification;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    /** 'buyer' atau 'seller' */
    #[Locked]
    public string $audience = 'buyer';

    private function type(): string
    {
        return $this->audience === 'seller' ? SellerNotification::class : BuyerNotification::class;
    }

    #[Computed]
    public function notifications(): LengthAwarePaginator
    {
        return Auth::user()
            ->notifications()
            ->where('type', $this->type())
            ->paginate(15);
    }

    #[Computed]
    public function unread(): int
    {
        return Auth::user()
            ->unreadNotifications()
            ->where('type', $this->type())
            ->count();
    }

    /**
     * Tandai dibaca lalu buka tujuannya. Hanya alamat di website ini yang diikuti.
     */
    public function open(string $id): void
    {
        $notification = Auth::user()
            ->notifications()
            ->where('type', $this->type())
            ->whereKey($id)
            ->first();

        if ($notification === null) {
            return;
        }

        $notification->markAsRead();

        unset($this->notifications, $this->unread);

        $url = (string) ($notification->data['url'] ?? '');

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            $this->redirect($url, navigate: true);
        }
    }

    public function markAllRead(): void
    {
        Auth::user()
            ->unreadNotifications()
            ->where('type', $this->type())
            ->update(['read_at' => now()]);

        unset($this->notifications, $this->unread);

        Flux::toast(variant: 'success', text: 'Semua notifikasi ditandai sudah dibaca.');
    }
}; ?>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-blue-900/70 dark:text-zinc-400">
            {{ $this->unread > 0 ? $this->unread.' notifikasi belum dibaca' : 'Semua notifikasi sudah dibaca' }}
        </p>

        @if ($this->unread > 0)
            <flux:button size="sm" wire:click="markAllRead" wire:loading.attr="disabled" wire:target="markAllRead">
                Tandai semua dibaca
            </flux:button>
        @endif
    </div>

    @if ($this->notifications->isEmpty())
        <div class="rounded-2xl border border-dashed border-blue-200 bg-white py-16 text-center dark:border-zinc-600 dark:bg-zinc-900">
            <flux:icon name="bell-alert" class="mx-auto size-10 text-blue-300" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada notifikasi</p>
        </div>
    @else
        <ul class="divide-y divide-blue-50 overflow-hidden rounded-2xl border border-blue-100 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-900">
            @foreach ($this->notifications as $notification)
                <li wire:key="notification-{{ $notification->id }}">
                    <button
                        type="button"
                        wire:click="open('{{ $notification->id }}')"
                        class="flex w-full items-start gap-3 px-5 py-4 text-start transition hover:bg-blue-50 dark:hover:bg-zinc-800"
                    >
                        <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-transparent' : 'bg-blue-600' }}"></span>

                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-blue-950 dark:text-white">{{ $notification->data['title'] ?? '' }}</span>
                            <span class="block text-sm text-blue-900/80 dark:text-zinc-300">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="mt-1 block text-xs text-blue-900/50 dark:text-zinc-500">{{ $notification->created_at?->diffForHumans() }}</span>
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>

        @if ($this->notifications->hasPages())
            <div>{{ $this->notifications->links() }}</div>
        @endif
    @endif
</div>