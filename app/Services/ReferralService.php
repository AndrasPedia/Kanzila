<?php

namespace App\Services;

use App\Exceptions\ReferralException;
use App\Models\AffiliateProfile;
use App\Models\User;

class ReferralService
{
    /**
     * Cari affiliate pemilik kode, dan pastikan kodenya boleh dipakai pembeli ini.
     *
     * @throws ReferralException
     */
    public function resolve(string $code, User $buyer): AffiliateProfile
    {
        $code = AffiliateProfile::normalizeCode($code);

        if ($code === '') {
            throw new ReferralException('Masukkan kode referral.');
        }

        $profile = AffiliateProfile::query()->where('code', $code)->first();

        // Kode affiliate yang ditangguhkan sama saja dengan tidak ada.
        if ($profile === null || ! $profile->isApproved()) {
            throw new ReferralException('Kode referral tidak ditemukan atau tidak berlaku.');
        }

        if ($profile->user_id === $buyer->id) {
            throw new ReferralException('Kamu tidak bisa memakai kode referralmu sendiri.');
        }

        return $profile;
    }
}
