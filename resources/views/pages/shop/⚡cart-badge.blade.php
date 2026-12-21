<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function count(): int
    {
        return (int) (Auth::user()?->cart?->items()->sum('quantity') ?? 0);
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        unset($this->count);
    }
}; ?>

<a
    href="{{ route('cart') }}"
    wire:navigate
    aria-label="Keranjang belanja"
    class="inline-flex h-10 items-center gap-2 rounded-full bg-blue-800 px-5 text-sm font-semibold text-white transition hover:bg-blue-900"
>
    <flux:icon name="shopping-cart" class="size-4 sm:hidden" />
    <span class="hidden sm:inline">Keranjang</span>
    <span>({{ $this->count > 99 ? '99+' : $this->count }})</span>
</a>