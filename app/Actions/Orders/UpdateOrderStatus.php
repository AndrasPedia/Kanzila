<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateOrderStatus
{
    /**
     * Ubah status pesanan dan catat riwayatnya. Jika dibatalkan, stok produk dan pemakaian voucher dikembalikan.
     *
     * @param  OrderStatus|null  $expectedCurrent  jika diisi, perubahan hanya jalan bila status saat ini sama
     * @param  string|null  $note  keterangan riwayat; bila kosong dipakai keterangan bawaan status
     *
     * @throws InvalidArgumentException jika perpindahan status tidak diizinkan
     */
    public function handle(Order $order, OrderStatus $newStatus, ?OrderStatus $expectedCurrent = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $expectedCurrent, $note) {
            // Kunci baris pesanan agar dua perubahan bersamaan tidak saling menimpa.
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if ($expectedCurrent !== null && $order->status !== $expectedCurrent) {
                throw new InvalidArgumentException('Status pesanan sudah berubah. Muat ulang halaman.');
            }

            if (! $order->status->canTransitionTo($newStatus)) {
                throw new InvalidArgumentException(
                    "Status tidak dapat diubah dari {$order->status->label()} ke {$newStatus->label()}."
                );
            }

            if ($newStatus === OrderStatus::Cancelled) {
                $this->restoreStock($order);
                $this->restoreVoucher($order);
            }

            $order->update(['status' => $newStatus]);

            $order->statusHistories()->create([
                'status' => $newStatus,
                'note' => $note ?? $newStatus->historyNote(),
            ]);

            return $order;
        });
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id !== null) {
                Product::withTrashed()
                    ->whereKey($item->product_id)
                    ->increment('stock', $item->quantity);
            }
        }
    }

    /**
     * Kembalikan satu pemakaian kuota voucher (voucher yang sudah dihapus dilewati).
     * Kalau checkout ini pecah jadi beberapa pesanan, kuota baru kembali setelah
     * pesanan terakhir yang memakai voucher itu dibatalkan.
     */
    private function restoreVoucher(Order $order): void
    {
        if ($order->voucher_id === null) {
            return;
        }

        if ($order->checkout_ref !== null) {
            $stillUsed = Order::query()
                ->where('checkout_ref', $order->checkout_ref)
                ->where('voucher_id', $order->voucher_id)
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->whereKeyNot($order->id)
                ->exists();

            if ($stillUsed) {
                return;
            }
        }

        Voucher::query()
            ->whereKey($order->voucher_id)
            ->where('used_count', '>', 0)
            ->decrement('used_count');
    }
}
