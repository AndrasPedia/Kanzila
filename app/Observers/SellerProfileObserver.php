<?php

namespace App\Observers;

use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Notifications\BuyerNotification;

class SellerProfileObserver
{
    /**
     * Keputusan admin atas pengajuan atau status toko: beri tahu pemiliknya.
     * Dikirim ke kotak masuk pembeli karena toko yang ditolak atau ditangguhkan tidak bisa membuka area penjual.
     */
    public function updated(SellerProfile $profile): void
    {
        if (! $profile->wasChanged('status')) {
            return;
        }

        $note = filled($profile->status_note) ? " Alasan: {$profile->status_note}" : '';

        $notification = match ($profile->status) {
            SellerStatus::Approved => new BuyerNotification(
                'Toko aktif',
                'Selamat! Tokomu aktif. Kamu sudah bisa menambah produk dan menerima pesanan.',
                route('seller.dashboard', [], false),
            ),
            SellerStatus::Rejected => new BuyerNotification(
                'Pengajuan penjual ditolak',
                'Pengajuan penjualmu ditolak.'.$note,
                route('seller.apply', [], false),
            ),
            SellerStatus::Suspended => new BuyerNotification(
                'Toko ditangguhkan',
                'Tokomu ditangguhkan.'.$note,
                route('user.dashboard', [], false),
            ),
            default => null,
        };

        if ($notification !== null) {
            $profile->loadMissing('user');
            $profile->user->notify($notification);
        }
    }
}
