<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\StoreReview;
use InvalidArgumentException;

class StoreReviewService
{
    /**
     * Simpan ulasan toko untuk sebuah pesanan; bila sudah pernah, ulasannya diperbarui.
     *
     * @throws InvalidArgumentException jika pesanan belum boleh diulas
     */
    public function submit(int $userId, Order $order, int $rating, ?string $comment): StoreReview
    {
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating harus 1 sampai 5.');
        }

        if ($order->user_id !== $userId) {
            throw new InvalidArgumentException('Pesanan tidak ditemukan.');
        }

        if ($order->seller_profile_id === null) {
            throw new InvalidArgumentException('Pesanan ini tidak berasal dari toko penjual.');
        }

        if ($order->status !== OrderStatus::Completed) {
            throw new InvalidArgumentException('Ulasan toko hanya bisa diberikan setelah pesanan selesai.');
        }

        return StoreReview::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'seller_profile_id' => $order->seller_profile_id,
                'user_id' => $userId,
                'rating' => $rating,
                'comment' => $comment,
            ],
        );
    }

    /**
     * Rating rata-rata (satu desimal) dan jumlah ulasan sebuah toko.
     *
     * @return array{average: float, count: int}
     */
    public function summary(SellerProfile $seller): array
    {
        $row = StoreReview::query()
            ->where('seller_profile_id', $seller->id)
            ->toBase()
            ->selectRaw('count(*) as total, avg(rating) as average')
            ->first();

        return [
            'average' => round((float) ($row->average ?? 0), 1),
            'count' => (int) ($row->total ?? 0),
        ];
    }
}
