<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris riwayat poin: poin dari satu pesanan yang selesai.
 *
 * @property int $id
 * @property int $affiliate_profile_id
 * @property int|null $order_id
 * @property string $order_number
 * @property int $order_total
 * @property float $rate
 * @property int $points
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['affiliate_profile_id', 'order_id', 'order_number', 'order_total', 'rate', 'points'])]
class AffiliatePoint extends Model
{
    protected function casts(): array
    {
        return [
            'order_total' => 'integer',
            'rate' => 'float',
            'points' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AffiliateProfile, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
