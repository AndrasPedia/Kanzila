<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Notifications\SellerNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductApprovalService
{
    /**
     * @throws InvalidArgumentException
     */
    public function approve(Product $product): void
    {
        $this->transition($product, [ApprovalStatus::Pending, ApprovalStatus::Rejected], ApprovalStatus::Approved, null);
    }

    /**
     * Tolak produk yang menunggu, atau tarik produk yang sudah disetujui.
     *
     * @throws InvalidArgumentException
     */
    public function reject(Product $product, string $note): void
    {
        $this->transition($product, [ApprovalStatus::Pending, ApprovalStatus::Approved], ApprovalStatus::Rejected, trim($note));
    }

    /**
     * @param  array<int, ApprovalStatus>  $from
     */
    private function transition(Product $product, array $from, ApprovalStatus $to, ?string $note): void
    {
        DB::transaction(function () use ($product, $from, $to, $note): void {
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($current->seller_profile_id === null) {
                throw new InvalidArgumentException('Produk toko tidak memerlukan persetujuan.');
            }

            if (! in_array($current->approval_status, $from, true)) {
                throw new InvalidArgumentException(
                    "Status produk tidak dapat diubah dari {$current->approval_status->label()} ke {$to->label()}."
                );
            }

            $current->forceFill(['approval_status' => $to, 'approval_note' => $note])->save();

            $this->notifySeller($current, $to, $note);
        });

        $product->refresh();
    }

    private function notifySeller(Product $product, ApprovalStatus $decision, ?string $note): void
    {
        $user = SellerProfile::query()->with('user')->find($product->seller_profile_id)?->user;

        if ($user === null) {
            return;
        }

        $url = route('seller.products.edit', $product, false);

        if ($decision === ApprovalStatus::Approved) {
            $user->notify(new SellerNotification(
                'Produk disetujui',
                "{$product->name} disetujui dan kini tampil di toko.",
                $url,
            ));

            return;
        }

        $user->notify(new SellerNotification(
            'Produk ditolak',
            "{$product->name} ditolak atau ditarik dari toko. Alasan: {$note}",
            $url,
        ));
    }
}
