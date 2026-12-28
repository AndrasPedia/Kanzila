<?php

namespace App\Observers;

use App\Enums\AffiliateStatus;
use App\Models\AffiliateProfile;
use App\Notifications\BuyerNotification;

class AffiliateProfileObserver
{
    /**
     * Keputusan admin atas pengajuan atau status affiliate: beri tahu pemiliknya
     * (lewat kotak masuk pembeli, karena yang ditolak atau ditangguhkan tidak punya area affiliate).
     */
    public function updated(AffiliateProfile $profile): void
    {
        if (! $profile->wasChanged('status')) {
            return;
        }

        $note = filled($profile->status_note) ? " Alasan: {$profile->status_note}" : '';

        $notification = match ($profile->status) {
            AffiliateStatus::Approved => new BuyerNotification(
                'Affiliate aktif',
                'Akun affiliate-mu aktif. Buat dan bagikan kode referral dari dashboard affiliate.',
                route('affiliate.dashboard', [], false),
            ),
            AffiliateStatus::Rejected => new BuyerNotification(
                'Pengajuan affiliate ditolak',
                'Pengajuan affiliate-mu ditolak.'.$note,
                route('affiliate.apply', [], false),
            ),
            AffiliateStatus::Suspended => new BuyerNotification(
                'Affiliate ditangguhkan',
                'Akun affiliate-mu ditangguhkan.'.$note,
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
