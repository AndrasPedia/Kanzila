<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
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
 * @property int|null $voucher_id
 * @property string|null $voucher_code
 * @property string $order_number
 * @property string|null $checkout_ref
 * @property OrderStatus $status
 * @property int $total_amount
 * @property int $discount_amount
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
    'status',
    'voucher_id',
    'voucher_code',
    'total_amount',
    'discount_amount',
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
        ];
    }

    /**
     * Jumlah barang sebelum potongan voucher; total_amount adalah yang harus dibayar.
     */
    public function subtotal(): int
    {
        return $this->total_amount + $this->discount_amount;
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
