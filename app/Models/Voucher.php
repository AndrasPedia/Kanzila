<?php

namespace App\Models;

use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $type
 * @property int $value
 * @property int $min_purchase
 * @property int|null $max_discount
 * @property int|null $quota
 * @property int $used_count
 * @property int|null $per_user_limit
 * @property string|null $starts_on
 * @property string|null $ends_on
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'code',
    'type',
    'value',
    'min_purchase',
    'max_discount',
    'quota',
    'per_user_limit',
    'starts_on',
    'ends_on',
    'is_active',
])]
class Voucher extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_purchase' => 'integer',
            'max_discount' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'per_user_limit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Kode selalu disimpan dan dicari dalam huruf besar.
     */
    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    /**
     * Potongan untuk subtotal tertentu. Total akhir tidak pernah di bawah Rp 1.
     */
    public function discountFor(int $subtotal): int
    {
        if ($this->type === self::TYPE_PERCENT) {
            $amount = intdiv($subtotal * $this->value, 100);

            if ($this->max_discount !== null) {
                $amount = min($amount, $this->max_discount);
            }
        } else {
            $amount = $this->value;
        }

        return max(0, min($amount, $subtotal - 1));
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        $today = Product::today();

        if ($this->starts_on !== null && substr($this->starts_on, 0, 10) > $today) {
            return 'Belum mulai';
        }

        if ($this->ends_on !== null && substr($this->ends_on, 0, 10) < $today) {
            return 'Berakhir';
        }

        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return 'Habis';
        }

        return 'Aktif';
    }

    public function discountText(): string
    {
        if ($this->type === self::TYPE_FIXED) {
            return Rupiah::format($this->value);
        }

        $text = $this->value.'%';

        if ($this->max_discount !== null) {
            $text .= ' (maks '.Rupiah::format($this->max_discount).')';
        }

        return $text;
    }

    public function periodText(): string
    {
        $start = $this->starts_on !== null ? Carbon::parse(substr($this->starts_on, 0, 10))->format('d/m/Y') : null;
        $end = $this->ends_on !== null ? Carbon::parse(substr($this->ends_on, 0, 10))->format('d/m/Y') : null;

        return match (true) {
            $start !== null && $end !== null => "{$start} - {$end}",
            $start !== null => "Mulai {$start}",
            $end !== null => "Sampai {$end}",
            default => 'Tanpa batas waktu',
        };
    }
}
