<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use App\Support\StoreSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $seller_profile_id
 * @property int|null $affiliate_profile_id
 * @property int|null $voucher_id
 * @property string|null $voucher_code
 * @property string|null $referral_code
 * @property string $order_number
 * @property string|null $checkout_ref
 * @property OrderStatus $status
 * @property int $total_amount
 * @property int $discount_amount
 * @property int $referral_discount
 * @property float|null $commission_rate
 * @property int|null $commission_amount
 * @property string $recipient_name
 * @property string $phone
 * @property string $shipping_address
 * @property string $city
 * @property string $province
 * @property string $postal_code
 * @property string|null $notes
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([OrderObserver::class])]
#[Fillable([
    'order_number',
    'checkout_ref',
    'seller_profile_id',
    'affiliate_profile_id',
    'status',
    'voucher_id',
    'voucher_code',
    'referral_code',
    'total_amount',
    'discount_amount',
    'referral_discount',
    'recipient_name',
    'phone',
    'shipping_address',
    'city',
    'province',
    'postal_code',
    'notes',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'integer',
            'discount_amount' => 'integer',
            'referral_discount' => 'integer',
            'commission_rate' => 'float',
            'commission_amount' => 'integer',
        ];
    }

    /**
     * Jumlah barang sebelum semua potongan (voucher dan referral); total_amount adalah yang harus dibayar.
     */
    public function subtotal(): int
    {
        return $this->total_amount + $this->discount_amount + $this->referral_discount;
    }

    /**
     * Komisi dari total pesanan, dibulatkan ke rupiah terdekat (setengah ke atas).
     * Dihitung dengan bilangan bulat (basis point) agar tidak kena galat desimal.
     */
    public static function commissionFor(int $total, float $rate): int
    {
        $basisPoints = (int) round($rate * 100);

        return intdiv($total * $basisPoints + 5000, 10000);
    }

    /**
     * Yang diterima penjual setelah komisi; null bila komisi belum ditetapkan.
     */
    public function sellerNet(): ?int
    {
        return $this->commission_amount === null
            ? null
            : $this->total_amount - $this->commission_amount;
    }

    /**
     * Persentase komisi untuk ditampilkan, misalnya "10" atau "2,5".
     */
    public function commissionLabel(): string
    {
        return StoreSettings::formatPercent((float) $this->commission_rate);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Toko penjual yang mengirim pesanan ini; null untuk pesanan toko (admin).
     *
     * @return BelongsTo<SellerProfile, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_profile_id');
    }

    /**
     * Affiliate pemilik kode referral yang dipakai pembeli; null bila tanpa kode.
     *
     * @return BelongsTo<AffiliateProfile, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Riwayat perubahan status, terbaru lebih dulu.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }
}
