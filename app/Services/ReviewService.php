<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use InvalidArgumentException;

class ReviewService
{
    /**
     * Pelanggan boleh mengulas bila punya pesanan Selesai yang berisi produk ini.
     */
    public function canReview(int $userId, int $productId): bool
    {
        return Order::query()
            ->where('user_id', $userId)
            ->where('status', OrderStatus::Completed->value)
            ->whereHas('items', fn ($query) => $query->where('product_id', $productId))
            ->exists();
    }

    /**
     * Simpan ulasan baru, atau perbarui ulasan lama milik pelanggan yang sama.
     *
     * @throws InvalidArgumentException jika belum berhak mengulas atau rating tidak valid
     */
    public function submit(int $userId, int $productId, int $rating, ?string $comment): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating harus antara 1 sampai 5.');
        }

        if (! $this->canReview($userId, $productId)) {
            throw new InvalidArgumentException('Kamu bisa mengulas produk ini setelah pesanannya berstatus Selesai.');
        }

        return Review::query()->updateOrCreate(
            ['user_id' => $userId, 'product_id' => $productId],
            ['rating' => $rating, 'comment' => $comment],
        );
    }

    /**
     * @return array{count: int, average: float}
     */
    public function summary(int $productId): array
    {
        $query = Review::query()->where('product_id', $productId);

        return [
            'count' => $query->count(),
            'average' => round((float) $query->avg('rating'), 1),
        ];
    }
}
