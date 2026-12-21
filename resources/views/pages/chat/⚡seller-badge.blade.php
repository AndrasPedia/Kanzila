<?php

use App\Models\SellerProfile;
use App\Services\ChatService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function unread(): int
    {
        $profile = SellerProfile::query()->where('user_id', Auth::id())->first();

        return $profile ? app(ChatService::class)->unreadForSeller($profile) : 0;
    }

    /**
     * Dipicu saat halaman chat menandai pesan sebagai dibaca; cukup memicu render ulang.
     */
    #[On('chat-read')]
    public function refresh(): void
    {
        // Render ulang otomatis.
    }
}; ?>

<span wire:poll.15s>
    @if ($this->unread > 0)
        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-xs font-bold text-blue-950">{{ $this->unread > 99 ? '99+' : $this->unread }}</span>
    @endif
</span>