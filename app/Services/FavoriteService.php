<?php

namespace App\Services;

use App\Models\Favorite;

class FavoriteService
{
    public function isFavorite(int $userId, int $productId): bool
    {
        return Favorite::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->exists();
    }

    /**
     * Tambah ke favorit bila belum ada, hapus bila sudah ada.
     *
     * @return bool true jika sekarang menjadi favorit
     */
    public function toggle(int $userId, int $productId): bool
    {
        $deleted = Favorite::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->delete();

        if ($deleted > 0) {
            return false;
        }

        // insertOrIgnore menghindari error jika dua klik masuk bersamaan.
        Favorite::query()->insertOrIgnore([
            'user_id' => $userId,
            'product_id' => $productId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }

    public function remove(int $userId, int $productId): void
    {
        Favorite::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->delete();
    }
}
