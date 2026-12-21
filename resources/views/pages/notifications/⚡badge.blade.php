<?php

use App\Notifications\BuyerNotification;
use App\Notifications\SellerNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /** 'buyer' atau 'seller' */
    public string $audience = 'buyer';

    #[Computed]
    public function count(): int
    {
        $type = $this->audience === 'seller' ? SellerNotification::class : BuyerNotification::class;

        return Auth::user()?->unreadNotifications()->where('type', $type)->count() ?? 0;
    }
}; ?>

<span wire:poll.30s>
    @if ($this->count > 0)
        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-xs font-bold text-blue-950">{{ $this->count > 99 ? '99+' : $this->count }}</span>
    @endif
</span>