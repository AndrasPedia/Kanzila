<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Notifications\BuyerNotification;
use App\Notifications\SellerNotification;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Auth;

class OrderObserver
{
    /**
     * Pesanan baru: beri tahu penjualnya (pesanan toko admin tidak punya penjual).
     */
    public function created(Order $order): void
    {
        $this->sellerOf($order)?->user->notify(new SellerNotification(
            'Pesanan baru',
            "Pesanan {$order->order_number} senilai ".Rupiah::format($order->total_amount).' menunggu konfirmasimu.',
            route('seller.orders.show', $order, false),
        ));
    }

    /**
     * Status berubah: beri tahu pembeli, dan penjual bila pesanan dibatalkan atau selesai.
     * Orang yang melakukan perubahan itu sendiri tidak diberi tahu.
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $actor = (int) Auth::id();
        $status = $order->status;
        $seller = $this->sellerOf($order);

        if ($actor !== $order->user_id) {
            $order->loadMissing('user');

            $order->user->notify(new BuyerNotification(
                'Status pesanan diperbarui',
                "Pesanan {$order->order_number} kini {$status->label()}.",
                route('orders.show', $order, false),
            ));
        }

        if (
            $seller !== null
            && $actor !== $seller->user_id
            && in_array($status, [OrderStatus::Cancelled, OrderStatus::Completed], true)
        ) {
            $seller->user->notify(new SellerNotification(
                $status === OrderStatus::Cancelled ? 'Pesanan dibatalkan' : 'Pesanan selesai',
                "Pesanan {$order->order_number} kini {$status->label()}.",
                route('seller.orders.show', $order, false),
            ));
        }
    }

    private function sellerOf(Order $order): ?SellerProfile
    {
        if ($order->seller_profile_id === null) {
            return null;
        }

        return SellerProfile::query()->with('user')->find($order->seller_profile_id);
    }
}
