<?php

namespace App\Support;

use App\Models\Product;

/**
 * Tautan referral: https://toko/?ref=KODE, atau langsung ke satu produk.
 * Fitur ini berdiri sendiri; kode manual di checkout tidak bergantung padanya.
 */
class ReferralLink
{
    public const COOKIE = 'referral_code';

    /** Berapa hari kode dari tautan diingat. */
    public const DAYS = 30;

    public static function url(string $code): string
    {
        return rtrim(url('/'), '/').'/?ref='.rawurlencode($code);
    }

    /**
     * Tautan yang langsung membuka halaman satu produk.
     */
    public static function productUrl(Product $product, string $code): string
    {
        return route('shop.product', $product).'?ref='.rawurlencode($code);
    }

    /**
     * Kode dari nilai ?ref=, huruf besar; null bila bentuknya tidak mungkin sebuah kode.
     */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $code = strtoupper(trim($value));

        return preg_match('/^[A-Z0-9]{4,20}$/', $code) === 1 ? $code : null;
    }
}
