<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\VoucherException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Rupiah;

class VoucherService
{
    /**
     * Cari voucher dari kode dan pastikan bisa dipakai untuk subtotal ini.
     *
     * @throws VoucherException
     */
    public function resolve(string $code, User $user, int $subtotal): Voucher
    {
        $voucher = Voucher::query()->where('code', Voucher::normalize($code))->first();

        if ($voucher === null) {
            throw new VoucherException('Kode voucher tidak ditemukan.');
        }

        $this->validate($voucher, $user, $subtotal);

        return $voucher;
    }

    /**
     * @throws VoucherException
     */
    public function validate(Voucher $voucher, User $user, int $subtotal): void
    {
        if (! $voucher->is_active) {
            throw new VoucherException('Voucher ini sudah tidak aktif.');
        }

        $today = Product::today();

        if ($voucher->starts_on !== null && substr($voucher->starts_on, 0, 10) > $today) {
            throw new VoucherException('Voucher ini belum berlaku.');
        }

        if ($voucher->ends_on !== null && substr($voucher->ends_on, 0, 10) < $today) {
            throw new VoucherException('Voucher ini sudah berakhir.');
        }

        if ($voucher->quota !== null && $voucher->used_count >= $voucher->quota) {
            throw new VoucherException('Kuota voucher ini sudah habis.');
        }

        if ($subtotal < $voucher->min_purchase) {
            throw new VoucherException('Minimal belanja '.Rupiah::format($voucher->min_purchase).' untuk memakai voucher ini.');
        }

        if ($voucher->per_user_limit !== null && $this->usedBy($voucher, $user) >= $voucher->per_user_limit) {
            throw new VoucherException('Kamu sudah memakai voucher ini.');
        }
    }

    /**
     * Berapa kali pelanggan memakai voucher ini. Pesanan yang dibatalkan tidak dihitung,
     * dan beberapa pesanan dari satu checkout dihitung satu kali.
     */
    public function usedBy(Voucher $voucher, User $user): int
    {
        $base = Order::query()
            ->where('user_id', $user->id)
            ->where('voucher_id', $voucher->id)
            ->where('status', '!=', OrderStatus::Cancelled->value);

        $perCheckout = (clone $base)->whereNotNull('checkout_ref')->distinct()->count('checkout_ref');
        $standalone = (clone $base)->whereNull('checkout_ref')->count();

        return $perCheckout + $standalone;
    }
}
