<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.user')] #[Title('Pesanan Saya')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $status = OrderStatus::tryFrom($this->status);

        return Order::query()
            ->where('user_id', Auth::id())
            ->withCount('items')
            ->with('seller')
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);
    }
}; ?>

<div class="space-y-6">
    <p class="text-sm text-blue-900/70 dark:text-zinc-400">Riwayat dan status pesananmu.</p>

    {{-- Tab status --}}
    <div class="flex flex-wrap gap-2">
        <button
            type="button"
            wire:click="$set('status', '')"
            @class([
                'rounded-full border px-4 py-2 text-sm font-medium transition',
                'border-blue-700 bg-blue-700 text-white' => $status === '',
                'border-blue-200 bg-white text-blue-950 hover:bg-blue-50 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white' => $status !== '',
            ])
        >
            Semua
        </button>

        @foreach (\App\Enums\OrderStatus::cases() as $case)
            <button
                type="button"
                wire:key="tab-{{ $case->value }}"
                wire:click="$set('status', '{{ $case->value }}')"
                @class([
                    'rounded-full border px-4 py-2 text-sm font-medium transition',
                    'border-blue-700 bg-blue-700 text-white' => $status === $case->value,
                    'border-blue-200 bg-white text-blue-950 hover:bg-blue-50 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white' => $status !== $case->value,
                ])
            >
                {{ $case->label() }}
            </button>
        @endforeach
    </div>

    @if ($this->orders->isEmpty())
        <div class="rounded-2xl border border-dashed border-blue-200 bg-white py-16 text-center dark:border-zinc-600 dark:bg-zinc-900">
            <flux:icon name="shopping-bag" class="mx-auto size-10 text-blue-300" />
            <p class="mt-3 font-medium text-blue-950 dark:text-white">Belum ada pesanan</p>
            <a
                href="{{ route('home') }}"
                wire:navigate
                class="mt-4 inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
            >
                Mulai Belanja
            </a>
        </div>
    @else
        <x-admin.panel flush>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">No. Pesanan</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Toko</th>
                            <th class="px-5 py-3 font-medium">Item</th>
                            <th class="px-5 py-3 font-medium">Total</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                        @foreach ($this->orders as $order)
                            <tr wire:key="order-{{ $order->id }}">
                                <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">{{ $order->order_number }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3">{{ $order->seller?->store_name ?? 'Toko' }}</td>
                                <td class="px-5 py-3">{{ $order->items_count }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                <td class="px-5 py-3">
                                    <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                </td>
                                <td class="px-5 py-3 text-end">
                                    <a
                                        href="{{ route('orders.show', $order) }}"
                                        wire:navigate
                                        class="inline-flex items-center rounded-full border border-blue-200 px-3 py-1 text-xs font-medium text-blue-800 transition hover:bg-blue-50"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($this->orders->hasPages())
                <div class="border-t border-blue-100 px-4 py-3 dark:border-zinc-700">
                    {{ $this->orders->links() }}
                </div>
            @endif
        </x-admin.panel>
    @endif
</div>