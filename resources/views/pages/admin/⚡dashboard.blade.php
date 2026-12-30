<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('Dashboard')] class extends Component {
    /**
     * Rentang awal-akhir hari, $daysAgo hari sebelum hari ini.
     *
     * @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}
     */
    private function between(int $daysAgo): array
    {
        $day = now()->subDays($daysAgo);

        return [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
    }

    private function revenueOn(int $daysAgo): int
    {
        return (int) Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereBetween('created_at', $this->between($daysAgo))
            ->sum('total_amount');
    }

    private function ordersOn(int $daysAgo): int
    {
        return Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereBetween('created_at', $this->between($daysAgo))
            ->count();
    }

    private function customersOn(int $daysAgo): int
    {
        return User::query()
            ->whereBetween('created_at', $this->between($daysAgo))
            ->count();
    }

    private function soldOn(int $daysAgo): int
    {
        return (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereBetween('orders.created_at', $this->between($daysAgo))
            ->sum('order_items.quantity');
    }

    /**
     * @return array{text: string, tone: string}
     */
    private function delta(int $today, int $yesterday): array
    {
        if ($yesterday === 0) {
            return [
                'text' => $today > 0 ? 'Kemarin belum ada' : 'Sama seperti kemarin',
                'tone' => 'flat',
            ];
        }

        $percent = (int) round(($today - $yesterday) / $yesterday * 100);

        return [
            'text' => ($percent > 0 ? '+' : '').$percent.'% dari kemarin',
            'tone' => $percent > 0 ? 'up' : ($percent < 0 ? 'down' : 'flat'),
        ];
    }

    /**
     * @return array<int, array{label: string, value: string, icon: string, change: string, tone: string}>
     */
    #[Computed]
    public function cards(): array
    {
        $revenue = [$this->revenueOn(0), $this->revenueOn(1)];
        $orders = [$this->ordersOn(0), $this->ordersOn(1)];
        $customers = [$this->customersOn(0), $this->customersOn(1)];
        $sold = [$this->soldOn(0), $this->soldOn(1)];

        $revenueDelta = $this->delta($revenue[0], $revenue[1]);
        $ordersDelta = $this->delta($orders[0], $orders[1]);
        $customersDelta = $this->delta($customers[0], $customers[1]);
        $soldDelta = $this->delta($sold[0], $sold[1]);

        return [
            ['label' => 'Pendapatan hari ini', 'value' => Rupiah::format($revenue[0]), 'icon' => 'banknotes', 'change' => $revenueDelta['text'], 'tone' => $revenueDelta['tone']],
            ['label' => 'Pesanan baru', 'value' => (string) $orders[0], 'icon' => 'shopping-bag', 'change' => $ordersDelta['text'], 'tone' => $ordersDelta['tone']],
            ['label' => 'Pelanggan baru', 'value' => (string) $customers[0], 'icon' => 'users', 'change' => $customersDelta['text'], 'tone' => $customersDelta['tone']],
            ['label' => 'Produk terjual', 'value' => (string) $sold[0], 'icon' => 'cube', 'change' => $soldDelta['text'], 'tone' => $soldDelta['tone']],
        ];
    }

    /**
     * Nilai pesanan (tidak dibatalkan) per hari selama 7 hari terakhir.
     *
     * @return array<int, array{label: string, total: int, percent: int, top: bool}>
     */
    #[Computed]
    public function weekly(): array
    {
        $totals = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $names = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $days = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);

            $days[] = [
                'label' => $names[$date->dayOfWeekIso - 1],
                'total' => (int) $totals->get($date->toDateString(), 0),
            ];
        }

        $max = max(array_column($days, 'total'));

        return array_map(fn (array $day) => [
            'label' => $day['label'],
            'total' => $day['total'],
            'percent' => $max > 0 ? max(4, (int) round($day['total'] / $max * 100)) : 4,
            'top' => $max > 0 && $day['total'] === $max,
        ], $days);
    }

    /**
     * @return array<int, array{product: Product, sold: int}>
     */
    #[Computed]
    public function bestSellers(): array
    {
        $sales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->whereNotNull('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, SUM(order_items.quantity) as sold')
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold')
            ->limit(4)
            ->get();

        $products = Product::withTrashed()
            ->with('category')
            ->whereIn('id', $sales->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $rows = [];

        foreach ($sales as $sale) {
            $product = $products->get($sale->product_id);

            if ($product) {
                $rows[] = ['product' => $product, 'sold' => (int) $sale->sold];
            }
        }

        return $rows;
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function lowStock(): Collection
    {
        return Product::query()
            ->with('category')
            ->lowStock()
            ->orderBy('stock')
            ->limit(4)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function recentOrders(): Collection
    {
        return Order::query()->latest()->limit(5)->get();
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-blue-950 dark:text-white">
                Selamat datang, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
            </h1>
            <p class="mt-1 text-sm text-blue-900/70 dark:text-zinc-400">Ringkasan toko {{ config('app.name') }} hari ini.</p>
        </div>

        <a
            href="{{ route('admin.products.create') }}"
            wire:navigate
            class="inline-flex items-center rounded-full bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
        >
            + Tambah produk
        </a>
    </div>

    {{-- Kartu angka --}}
       <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($this->cards as $card)
            <x-admin.stat-card
                wire:key="card-{{ $loop->index }}"
                :label="$card['label']"
                :value="$card['value']"
                :icon="$card['icon']"
                :change="$card['change']"
                :change-tone="$card['tone']"
            />
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Grafik 7 hari --}}
        <x-admin.panel title="Penjualan 7 hari terakhir" description="Nilai pesanan yang tidak dibatalkan." class="lg:col-span-2">
            <div class="mt-4 flex items-end gap-3">
                @foreach ($this->weekly as $day)
                    <div class="flex flex-1 flex-col items-center gap-2" wire:key="day-{{ $loop->index }}" title="{{ \App\Support\Rupiah::format($day['total']) }}">
                        <div class="flex h-44 w-full items-end">
                            <div
                                class="w-full rounded-t-lg {{ $day['top'] ? 'bg-blue-700' : 'bg-blue-100' }}"
                                style="height: {{ $day['percent'] }}%"
                            ></div>
                        </div>
                        <span class="text-xs text-blue-900/60 dark:text-zinc-400">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>

        {{-- Produk terlaris --}}
        <x-admin.panel title="Produk terlaris" description="30 hari terakhir.">
            @if (count($this->bestSellers) === 0)
                <p class="mt-3 text-sm text-blue-900/60 dark:text-zinc-400">Belum ada penjualan.</p>
            @else
                <ul class="mt-4 space-y-4">
                    @foreach ($this->bestSellers as $row)
                        <li class="flex items-center gap-3" wire:key="best-{{ $row['product']->id }}">
                            <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 dark:bg-zinc-800">
                                @if ($row['product']->image_path)
                                    <img src="{{ $row['product']->imageUrl() }}" alt="{{ $row['product']->name }}" class="size-full object-cover">
                                @else
                                    <flux:icon name="photo" class="size-6 text-blue-300" />
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium text-blue-950 dark:text-white">{{ $row['product']->name }}</div>
                                <div class="text-sm text-blue-900/60 dark:text-zinc-400">{{ $row['sold'] }} terjual</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.panel>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <x-admin.panel title="Pesanan terbaru" flush class="lg:col-span-2">
            <x-slot:action>
                <a href="{{ route('admin.orders.index') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Lihat semua</a>
            </x-slot:action>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-blue-100 text-blue-900/60 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Pesanan</th>
                            <th class="px-5 py-3 font-medium">Pelanggan</th>
                            <th class="px-5 py-3 font-medium">Total</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 dark:divide-zinc-700">
                        @forelse ($this->recentOrders as $order)
                            <tr wire:key="order-{{ $order->id }}">
                                <td class="px-5 py-3 font-medium text-blue-950 dark:text-white">
                                    <a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="hover:underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-5 py-3">{{ $order->recipient_name }}</td>
                                <td class="px-5 py-3">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                                <td class="px-5 py-3">
                                    <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-zinc-500">Belum ada pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.panel>

        {{-- Stok menipis --}}
        <x-admin.panel title="Stok menipis">
            <x-slot:action>
                <a href="{{ route('admin.products.index') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Lihat semua</a>
            </x-slot:action>

            @if ($this->lowStock->isEmpty())
                <p class="mt-3 text-sm text-blue-900/60 dark:text-zinc-400">Semua stok masih aman.</p>
            @else
                <ul class="mt-4 space-y-4">
                    @foreach ($this->lowStock as $product)
                        <li class="flex items-center gap-3" wire:key="low-{{ $product->id }}">
                            <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 dark:bg-zinc-800">
                                @if ($product->image_path)
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                                @else
                                    <flux:icon name="photo" class="size-6 text-blue-300" />
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium text-blue-950 dark:text-white">{{ $product->name }}</div>
                                <div class="truncate text-sm text-blue-900/60 dark:text-zinc-400">{{ $product->category?->name }}</div>
                            </div>

                            @if ($product->isOutOfStock())
                                <flux:badge color="red" size="sm">Habis</flux:badge>
                            @else
                                <flux:badge color="amber" size="sm">Sisa {{ $product->stock }}</flux:badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.panel>
    </div>
</section>