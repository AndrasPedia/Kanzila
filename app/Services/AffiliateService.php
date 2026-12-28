<?php

namespace App\Services;

use App\Enums\AffiliateCodeRequestStatus;
use App\Enums\AffiliateStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\AffiliateCodeRequest;
use App\Models\AffiliatePoint;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BuyerNotification;
use App\Support\StoreSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AffiliateService
{
    /**
     * Ajukan diri jadi affiliate. Pengajuan yang ditolak boleh dikirim ulang.
     *
     * @param  array{phone: string, promotion_plan: string}  $data
     *
     * @throws InvalidArgumentException jika akun tidak boleh mengajukan atau sudah punya pengajuan aktif
     */
    public function apply(User $user, array $data): AffiliateProfile
    {
        if ($user->role !== UserRole::User) {
            throw new InvalidArgumentException('Hanya akun pelanggan yang dapat mengajukan diri sebagai affiliate.');
        }

        $profile = AffiliateProfile::query()->where('user_id', $user->id)->first();

        if ($profile !== null) {
            if ($profile->status === AffiliateStatus::Pending) {
                throw new InvalidArgumentException('Pengajuanmu masih menunggu persetujuan admin.');
            }

            if ($profile->status === AffiliateStatus::Approved) {
                throw new InvalidArgumentException('Kamu sudah menjadi affiliate.');
            }

            if ($profile->status === AffiliateStatus::Suspended) {
                throw new InvalidArgumentException('Akun affiliate-mu sedang ditangguhkan. Hubungi admin.');
            }
        }

        $profile ??= new AffiliateProfile;

        $profile->fill([
            'phone' => trim($data['phone']),
            'promotion_plan' => trim($data['promotion_plan']),
        ]);

        $profile->forceFill([
            'user_id' => $user->id,
            'status' => AffiliateStatus::Pending,
            'status_note' => null,
            'reviewed_at' => null,
        ]);

        $profile->save();

        return $profile;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function approve(AffiliateProfile $profile): void
    {
        $this->transition($profile, [AffiliateStatus::Pending, AffiliateStatus::Rejected], AffiliateStatus::Approved, null);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function reject(AffiliateProfile $profile, string $note): void
    {
        $this->transition($profile, [AffiliateStatus::Pending], AffiliateStatus::Rejected, trim($note));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function suspend(AffiliateProfile $profile, string $note): void
    {
        $this->transition($profile, [AffiliateStatus::Approved], AffiliateStatus::Suspended, trim($note));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function reinstate(AffiliateProfile $profile): void
    {
        $this->transition($profile, [AffiliateStatus::Suspended], AffiliateStatus::Approved, null);
    }

    /**
     * Ajukan kode referral (kode pertama atau ganti kode): 4 sampai 20 huruf atau angka, disimpan huruf besar.
     * Kode baru baru berlaku setelah admin menyetujui; kode lama tetap berlaku sampai saat itu.
     *
     * @throws InvalidArgumentException
     */
    public function requestCode(AffiliateProfile $profile, string $code): AffiliateCodeRequest
    {
        $code = AffiliateProfile::normalizeCode($code);

        if (preg_match('/^[A-Z0-9]{4,20}$/', $code) !== 1) {
            throw new InvalidArgumentException('Kode hanya boleh huruf dan angka, 4 sampai 20 karakter.');
        }

        return DB::transaction(function () use ($profile, $code): AffiliateCodeRequest {
            // Kunci baris affiliate agar dua pengajuan dari akun yang sama tidak lolos bersamaan.
            $current = AffiliateProfile::query()->lockForUpdate()->findOrFail($profile->id);

            if (! $current->isApproved()) {
                throw new InvalidArgumentException('Hanya affiliate yang aktif yang dapat mengajukan kode.');
            }

            if ($current->code === $code) {
                throw new InvalidArgumentException('Kode ini sudah menjadi kodemu.');
            }

            $hasPending = AffiliateCodeRequest::query()
                ->where('affiliate_profile_id', $current->id)
                ->where('status', AffiliateCodeRequestStatus::Pending->value)
                ->exists();

            if ($hasPending) {
                throw new InvalidArgumentException('Kamu masih punya pengajuan kode yang menunggu persetujuan admin.');
            }

            $taken = AffiliateProfile::query()
                ->where('code', $code)
                ->whereKeyNot($current->id)
                ->exists();

            if ($taken) {
                throw new InvalidArgumentException('Kode ini sudah dipakai affiliate lain.');
            }

            $requestedByOther = AffiliateCodeRequest::query()
                ->where('code', $code)
                ->where('status', AffiliateCodeRequestStatus::Pending->value)
                ->exists();

            if ($requestedByOther) {
                throw new InvalidArgumentException('Kode ini sedang diajukan affiliate lain.');
            }

            $request = new AffiliateCodeRequest;
            $request->forceFill([
                'affiliate_profile_id' => $current->id,
                'code' => $code,
                'status' => AffiliateCodeRequestStatus::Pending,
            ])->save();

            return $request;
        });
    }

    /**
     * Setujui pengajuan kode: kode baru langsung berlaku, kode lama tidak berlaku lagi.
     *
     * @throws InvalidArgumentException
     */
    public function approveCode(AffiliateCodeRequest $request): void
    {
        try {
            $code = DB::transaction(function () use ($request): string {
                $current = AffiliateCodeRequest::query()->lockForUpdate()->findOrFail($request->id);

                if ($current->status !== AffiliateCodeRequestStatus::Pending) {
                    throw new InvalidArgumentException('Pengajuan kode ini sudah diproses.');
                }

                $profile = AffiliateProfile::query()->lockForUpdate()->findOrFail($current->affiliate_profile_id);

                if (! $profile->isApproved()) {
                    throw new InvalidArgumentException('Affiliate ini sedang tidak aktif, kode tidak dapat disetujui.');
                }

                $taken = AffiliateProfile::query()
                    ->where('code', $current->code)
                    ->whereKeyNot($profile->id)
                    ->exists();

                if ($taken) {
                    throw new InvalidArgumentException('Kode ini sudah dipakai affiliate lain. Tolak pengajuan ini.');
                }

                $profile->forceFill(['code' => $current->code])->save();

                $current->forceFill([
                    'status' => AffiliateCodeRequestStatus::Approved,
                    'status_note' => null,
                    'reviewed_at' => now(),
                ])->save();

                return $current->code;
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('Kode ini sudah dipakai affiliate lain. Tolak pengajuan ini.');
        }

        $request->refresh();

        $this->notifyCodeOwner($request, 'Kode referral disetujui', "Kode referralmu kini {$code}.");
    }

    /**
     * Tolak pengajuan kode; kode yang sedang berlaku tidak berubah.
     *
     * @throws InvalidArgumentException
     */
    public function rejectCode(AffiliateCodeRequest $request, string $note): void
    {
        $note = trim($note);

        DB::transaction(function () use ($request, $note): void {
            $current = AffiliateCodeRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($current->status !== AffiliateCodeRequestStatus::Pending) {
                throw new InvalidArgumentException('Pengajuan kode ini sudah diproses.');
            }

            $current->forceFill([
                'status' => AffiliateCodeRequestStatus::Rejected,
                'status_note' => $note,
                'reviewed_at' => now(),
            ])->save();
        });

        $request->refresh();

        $this->notifyCodeOwner($request, 'Pengajuan kode ditolak', "Kode {$request->code} ditolak: {$note}");
    }

    /**
     * Batalkan pengajuan kode yang masih menunggu (oleh affiliate-nya sendiri).
     *
     * @throws InvalidArgumentException
     */
    public function cancelCode(AffiliateCodeRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            $current = AffiliateCodeRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($current->status !== AffiliateCodeRequestStatus::Pending) {
                throw new InvalidArgumentException('Pengajuan kode ini sudah diproses.');
            }

            $current->delete();
        });
    }

    /**
     * Poin dari total pesanan: persen yang dibulatkan ke terdekat (setengah ke atas), 1 poin = Rp 1.
     * Dihitung dengan bilangan bulat (basis point) agar tidak kena galat desimal.
     */
    public static function pointsFor(int $total, float $rate): int
    {
        $basisPoints = (int) round($rate * 100);

        return intdiv($total * $basisPoints + 5000, 10000);
    }

    /**
     * Beri poin kepada affiliate pemilik kode referral pada pesanan yang baru Selesai.
     * Satu pesanan hanya menghasilkan poin sekali; affiliate yang sedang ditangguhkan
     * tidak mendapat poin, begitu pula bila persentase poin 0.
     */
    public function awardPoints(Order $order): ?AffiliatePoint
    {
        if ($order->status !== OrderStatus::Completed || $order->affiliate_profile_id === null) {
            return null;
        }

        $profile = AffiliateProfile::query()->with('user')->find($order->affiliate_profile_id);

        if ($profile === null || ! $profile->isApproved()) {
            return null;
        }

        $rate = StoreSettings::affiliatePointRate();
        $points = self::pointsFor($order->total_amount, $rate);

        if ($points <= 0) {
            return null;
        }

        $point = AffiliatePoint::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'affiliate_profile_id' => $profile->id,
                'order_number' => $order->order_number,
                'order_total' => $order->total_amount,
                'rate' => $rate,
                'points' => $points,
            ],
        );

        if ($point->wasRecentlyCreated) {
            $profile->user->notify(new BuyerNotification(
                'Poin masuk',
                '+'.number_format($points, 0, ',', '.')." poin dari pesanan {$order->order_number}.",
                route('affiliate.dashboard', [], false),
            ));
        }

        return $point;
    }

    private function notifyCodeOwner(AffiliateCodeRequest $request, string $title, string $message): void
    {
        $request->loadMissing('affiliate.user');

        $request->affiliate->user->notify(new BuyerNotification(
            $title,
            $message,
            route('affiliate.dashboard', [], false),
        ));
    }

    /**
     * @param  array<int, AffiliateStatus>  $from
     */
    private function transition(AffiliateProfile $profile, array $from, AffiliateStatus $to, ?string $note): void
    {
        DB::transaction(function () use ($profile, $from, $to, $note): void {
            // Kunci baris agar dua admin tidak saling menimpa.
            $current = AffiliateProfile::query()->lockForUpdate()->findOrFail($profile->id);

            if (! in_array($current->status, $from, true)) {
                throw new InvalidArgumentException(
                    "Status affiliate tidak dapat diubah dari {$current->status->label()} ke {$to->label()}."
                );
            }

            $current->forceFill([
                'status' => $to,
                'status_note' => $note,
                'reviewed_at' => now(),
            ])->save();
        });

        $profile->refresh();
    }
}
