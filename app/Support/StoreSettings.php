<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Pengaturan toko (nama, logo, bar promo, footer) yang disimpan di database dan di-cache.
 */
final class StoreSettings
{
    private const CACHE_KEY = 'store.settings';

    public const DEFAULT_PROMO = 'Gratis ongkir untuk pembelian pertama';

    public const DEFAULT_ABOUT = 'Toko online serba ada, ditata rapi dalam satu tempat.';

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        try {
            /** @var array<string, string|null> $settings */
            $settings = Cache::rememberForever(
                self::CACHE_KEY,
                fn (): array => Setting::query()->pluck('value', 'key')->all(),
            );

            return $settings;
        } catch (\Throwable) {
            // Tabel belum ada (mis. saat migrate pertama kali): pakai nilai bawaan.
            return [];
        }
    }

    public static function get(string $key): ?string
    {
        $value = self::all()[$key] ?? null;

        return filled($value) ? $value : null;
    }

    public static function name(): string
    {
        return self::get('store_name') ?? (string) config('app.name');
    }

    public static function logoPath(): ?string
    {
        return self::get('store_logo');
    }

    public static function logoUrl(): ?string
    {
        $path = self::logoPath();

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Bar promo menyala bawaan; baru mati bila admin mematikannya.
     */
    public static function promoEnabled(): bool
    {
        $value = self::all()['promo_enabled'] ?? null;

        return $value === null ? true : $value === '1';
    }

    public static function promoText(): string
    {
        return self::get('promo_text') ?? self::DEFAULT_PROMO;
    }

    public static function footerAbout(): string
    {
        return self::get('footer_about') ?? self::DEFAULT_ABOUT;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);

        self::apply();
    }

    /**
     * Terapkan nama toko ke config, sehingga semua `config('app.name')` ikut berubah.
     */
    public static function apply(): void
    {
        $name = self::get('store_name');

        if ($name !== null) {
            config(['app.name' => $name]);
        }
    }
}
