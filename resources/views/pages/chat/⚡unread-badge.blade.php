<?php

use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    /**
     * Admin: pesan pelanggan yang belum dibaca. Pelanggan: balasan toko yang belum dibaca.
     */
    #[Computed]
    public function unread(): int
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return 0;
        }

        $service = app(ChatService::class);

        return $user->isAdmin()
            ? $service->unreadForAdmin()
            : $service->unreadForCustomer($user);
    }

    /**
     * Dipicu saat halaman chat menandai pesan sebagai dibaca; cukup memicu render ulang.
     */
    #[On('chat-read')]
    public function refreshBadge(): void
    {
    }
}; ?>

<span wire:poll.15s.visible>
    @if ($this->unread > 0)
        <flux:badge color="red" size="sm">{{ $this->unread > 99 ? '99+' : $this->unread }}</flux:badge>
    @endif
</span>