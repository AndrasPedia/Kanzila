<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\SellerStatus;
use Carbon\CarbonInterface;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $category_id
 * @property int|null $seller_profile_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $price
 * @property string|null $discount_type
 * @property int|null $discount_value
 * @property string|null $discount_starts_on
 * @property string|null $discount_ends_on
 * @property int $stock
 * @property string|null $image_path
 * @property bool $is_featured
 * @property bool $is_active
 * @property ApprovalStatus $approval_status
 * @property string|null $approval_note
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'price',
    'discount_type',
    'discount_value',
    'discount_starts_on',
    'discount_ends_on',
    'stock',
    'image_path',
    'is_featured',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /** Produk dianggap "hampir habis" jika stoknya sama dengan atau di bawah angka ini. */
    public const LOW_STOCK_THRESHOLD = 5;

    public const DISCOUNT_PERCENT = 'percent';

    public const DISCOUNT_FIXED = 'fixed';

    /** Tanggal mulai dan selesai diskon dihitung menurut zona waktu ini. */
    public const DISCOUNT_TIMEZONE = 'Asia/Jakarta';

    /**
     * Produk baru dianggap disetujui, sama seperti bawaan kolom di database.
     * Produk penjual diubah jadi menunggu saat dibuat.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'approval_status' => 'approved',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_value' => 'integer',
            'stock' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'approval_status' => ApprovalStatus::class,
        ];
    }

    /**
     * Foto tambahan, urut sesuai posisi.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Toko penjual; null untuk produk milik toko (admin).
     *
     * @return BelongsTo<SellerProfile, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_profile_id');
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Produk yang boleh tampil dan dibeli: aktif, disetujui admin, dan penjualnya
     * (bila ada) tidak sedang ditangguhkan.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query
            ->where('products.is_active', true)
            ->where('products.approval_status', ApprovalStatus::Approved->value)
            ->where(function (Builder $inner) {
                $inner->whereNull('products.seller_profile_id')
                    ->orWhereHas('seller', fn ($seller) => $seller->where('status', SellerStatus::Approved->value));
            });
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('stock', '<=', self::LOW_STOCK_THRESHOLD);
    }

    /**
     * Urutkan menurut harga akhir (setelah diskon yang sedang aktif).
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOrderByEffectivePrice(Builder $query, string $direction = 'asc'): void
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $today = self::today();

        $query->orderByRaw(
            '(CASE WHEN discount_type IS NOT NULL AND discount_value > 0 '
            .'AND (discount_starts_on IS NULL OR discount_starts_on <= ?) '
            .'AND (discount_ends_on IS NULL OR discount_ends_on >= ?) '
            .'THEN (CASE discount_type '
            ."WHEN 'percent' THEN price * (100 - discount_value) / 100 "
            ."WHEN 'fixed' THEN (CASE WHEN discount_value >= price THEN 1 ELSE price - discount_value END) "
            .'ELSE price END) '
            .'ELSE price END) '.$direction,
            [$today, $today],
        );
    }

    /**
     * Versi per-produk dari scope active(): boleh tampil dan dibeli sekarang.
     */
    public function isAvailable(): bool
    {
        if (! $this->is_active || $this->approval_status !== ApprovalStatus::Approved) {
            return false;
        }

        return $this->seller_profile_id === null || $this->seller?->isApproved() === true;
    }

    /**
     * Apakah produk ini milik toko si pengguna.
     */
    public function isOwnedBy(?User $user): bool
    {
        if ($user === null || $this->seller_profile_id === null) {
            return false;
        }

        return $user->sellerProfile?->id === $this->seller_profile_id;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock <= self::LOW_STOCK_THRESHOLD;
    }

    /**
     * Tanggal hari ini menurut WIB (format Y-m-d).
     */
    public static function today(): string
    {
        return now(self::DISCOUNT_TIMEZONE)->toDateString();
    }

    /**
     * Besar potongan untuk harga tertentu. Hasilnya tidak pernah membuat harga akhir di bawah Rp 1.
     */
    public static function calculateDiscount(int $price, string $type, int $value): int
    {
        $amount = $type === self::DISCOUNT_PERCENT
            ? intdiv($price * $value, 100)
            : $value;

        return max(0, min($amount, $price - 1));
    }

    /**
     * Apakah jadwal diskon produk ini sedang berlaku (jenis, besar, dan tanggal).
     */
    public function isDiscountActive(): bool
    {
        if ($this->discount_type === null || (int) $this->discount_value < 1) {
            return false;
        }

        $today = self::today();

        if ($this->discount_starts_on !== null && substr($this->discount_starts_on, 0, 10) > $today) {
            return false;
        }

        if ($this->discount_ends_on !== null && substr($this->discount_ends_on, 0, 10) < $today) {
            return false;
        }

        return true;
    }

    /**
     * Potongan rupiah yang sedang berlaku; 0 bila tidak ada diskon aktif.
     */
    public function discountAmount(): int
    {
        if (! $this->isDiscountActive()) {
            return 0;
        }

        return self::calculateDiscount($this->price, (string) $this->discount_type, (int) $this->discount_value);
    }

    public function hasDiscount(): bool
    {
        return $this->discountAmount() > 0;
    }

    /**
     * Harga yang harus dibayar pembeli sekarang.
     */
    public function effectivePrice(): int
    {
        return $this->price - $this->discountAmount();
    }

    /**
     * Lencana diskon dalam persen, misalnya "-20%"; null bila tidak ada diskon aktif.
     */
    public function discountLabel(): ?string
    {
        $amount = $this->discountAmount();

        if ($amount < 1 || $this->price < 1) {
            return null;
        }

        return '-'.max(1, (int) round($amount / $this->price * 100)).'%';
    }

    /**
     * URL gambar produk, atau null jika belum ada gambar.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : null;
    }

    /**
     * Buat slug unik dari nama produk. Produk yang sudah dihapus ikut dicek,
     * karena kolom slug bersifat unik di seluruh tabel.
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $counter = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
