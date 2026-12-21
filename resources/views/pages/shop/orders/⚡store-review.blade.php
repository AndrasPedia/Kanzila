<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\StoreReview;
use App\Services\StoreReviewService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $orderId;

    public int $rating = 0;

    public string $comment = '';

    public function mount(Order $order): void
    {
        // Pesanan milik orang lain diperlakukan seolah tidak ada.
        abort_unless($order->user_id === Auth::id(), 404);

        $this->orderId = $order->id;
    }

    #[Computed]
    public function order(): Order
    {
        return Order::query()
            ->where('user_id', Auth::id())
            ->with('seller')
            ->findOrFail($this->orderId);
    }

    #[Computed]
    public function review(): ?StoreReview
    {
        return StoreReview::query()
            ->where('order_id', $this->orderId)
            ->where('user_id', Auth::id())
            ->first();
    }

    /** Pesanan harus Selesai dan berasal dari toko penjual. */
    #[Computed]
    public function canReview(): bool
    {
        return $this->order->status === OrderStatus::Completed && $this->order->seller !== null;
    }

    public function open(): void
    {
        $this->resetErrorBag();

        if (! $this->canReview) {
            Flux::toast(variant: 'danger', text: 'Toko ini belum bisa diulas.');

            return;
        }

        $this->rating = $this->review?->rating ?? 0;
        $this->comment = $this->review?->comment ?? '';

        Flux::modal('store-review')->show();
    }

    public function submit(): void
    {
        if (! $this->canReview) {
            Flux::toast(variant: 'danger', text: 'Toko ini belum bisa diulas.');

            return;
        }

        $this->validate(
            [
                'rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
                'rating.between' => 'Pilih rating 1 sampai 5 bintang.',
            ],
            ['comment' => 'ulasan'],
        );

        try {
            app(StoreReviewService::class)->submit(
                (int) Auth::id(),
                $this->order,
                $this->rating,
                trim($this->comment) ?: null,
            );
        } catch (\InvalidArgumentException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->review);

        Flux::modal('store-review')->close();
        Flux::toast(variant: 'success', text: 'Terima kasih! Ulasan tokomu tersimpan.');
    }
}; ?>

<div>
    @if ($this->canReview)
        <x-admin.panel title="Ulasan toko" :description="'Bagaimana pengalamanmu berbelanja di '.$this->order->seller->store_name.'?'">
            @if ($this->review)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-0.5">
                            @foreach (range(1, 5) as $star)
                                <flux:icon name="star" variant="solid" class="size-5 {{ $this->review->rating >= $star ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}" />
                            @endforeach
                        </div>

                        @if ($this->review->comment)
                            <p class="mt-2 text-sm text-blue-900/80 dark:text-zinc-300">{{ $this->review->comment }}</p>
                        @endif
                    </div>

                    <button type="button" wire:click="open" class="text-sm font-medium text-blue-700 hover:underline">Ubah ulasan</button>
                </div>
            @else
                <button
                    type="button"
                    wire:click="open"
                    class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
                >
                    Beri ulasan toko
                </button>
            @endif
        </x-admin.panel>

        <flux:modal name="store-review" class="w-full max-w-md">
            <form wire:submit="submit" novalidate class="space-y-5">
                <div>
                    <flux:heading size="lg">Ulasan toko</flux:heading>
                    <flux:text class="mt-1">{{ $this->order->seller->store_name }}</flux:text>
                </div>

                <div>
                    <div class="flex items-center gap-1" role="group" aria-label="Pilih rating">
                        @foreach (range(1, 5) as $star)
                            <button
                                type="button"
                                wire:key="store-rate-{{ $star }}"
                                wire:click="$set('rating', {{ $star }})"
                                aria-label="{{ $star }} bintang"
                                aria-pressed="{{ $rating >= $star ? 'true' : 'false' }}"
                                class="rounded p-0.5 transition hover:scale-110"
                            >
                                <flux:icon
                                    name="star"
                                    variant="solid"
                                    class="size-9 {{ $rating >= $star ? 'text-amber-400' : 'text-blue-100 dark:text-zinc-700' }}"
                                />
                            </button>
                        @endforeach
                    </div>

                    <flux:error name="rating" />
                </div>

                <div>
                    <flux:textarea wire:model="comment" rows="4" placeholder="Ceritakan pengalamanmu dengan toko ini, misalnya kecepatan kirim dan keramahan penjual (opsional)" />
                    <flux:error name="comment" />
                </div>

                <div class="flex gap-2">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button variant="ghost">Batal</flux:button>
                    </flux:modal.close>

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit">
                        Kirim ulasan
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>