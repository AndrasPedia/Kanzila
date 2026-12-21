<?php

namespace App\Services;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SellerService
{
    /**
     * Ajukan diri jadi penjual. Pengajuan yang ditolak boleh dikirim ulang.
     *
     * @param  array{store_name: string, description: string, phone: string}  $data
     *
     * @throws InvalidArgumentException jika akun tidak boleh mengajukan atau sudah punya pengajuan aktif
     */
    public function apply(User $user, array $data): SellerProfile
    {
        if ($user->role !== UserRole::User) {
            throw new InvalidArgumentException('Hanya akun pelanggan yang dapat mengajukan diri sebagai penjual.');
        }

        $profile = SellerProfile::query()->where('user_id', $user->id)->first();

        if ($profile !== null) {
            if ($profile->status === SellerStatus::Pending) {
                throw new InvalidArgumentException('Pengajuanmu masih menunggu persetujuan admin.');
            }

            if ($profile->status === SellerStatus::Approved) {
                throw new InvalidArgumentException('Kamu sudah menjadi penjual.');
            }

            if ($profile->status === SellerStatus::Suspended) {
                throw new InvalidArgumentException('Akun penjualmu sedang ditangguhkan. Hubungi admin.');
            }
        }

        $name = trim($data['store_name']);

        try {
            $profile ??= new SellerProfile;

            $profile->fill([
                'store_name' => $name,
                'slug' => SellerProfile::uniqueSlug($name, $profile->exists ? $profile->id : null),
                'description' => trim($data['description']),
                'phone' => trim($data['phone']),
            ]);

            $profile->forceFill([
                'user_id' => $user->id,
                'status' => SellerStatus::Pending,
                'status_note' => null,
                'reviewed_at' => null,
            ]);

            $profile->save();
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('Nama toko ini sudah dipakai.');
        }

        return $profile;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function approve(SellerProfile $profile): void
    {
        $this->transition($profile, [SellerStatus::Pending, SellerStatus::Rejected], SellerStatus::Approved, null);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function reject(SellerProfile $profile, string $note): void
    {
        $this->transition($profile, [SellerStatus::Pending], SellerStatus::Rejected, trim($note));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function suspend(SellerProfile $profile, string $note): void
    {
        $this->transition($profile, [SellerStatus::Approved], SellerStatus::Suspended, trim($note));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function reinstate(SellerProfile $profile): void
    {
        $this->transition($profile, [SellerStatus::Suspended], SellerStatus::Approved, null);
    }

    /**
     * @param  array<int, SellerStatus>  $from
     */
    private function transition(SellerProfile $profile, array $from, SellerStatus $to, ?string $note): void
    {
        DB::transaction(function () use ($profile, $from, $to, $note): void {
            // Kunci baris agar dua admin tidak saling menimpa.
            $current = SellerProfile::query()->lockForUpdate()->findOrFail($profile->id);

            if (! in_array($current->status, $from, true)) {
                throw new InvalidArgumentException(
                    "Status penjual tidak dapat diubah dari {$current->status->label()} ke {$to->label()}."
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
