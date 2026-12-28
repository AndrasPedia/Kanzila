<?php

namespace App\Models;

use App\Enums\AffiliateStatus;
use App\Observers\AffiliateProfileObserver;
use Carbon\CarbonInterface;
use Database\Factories\AffiliateProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $phone
 * @property string $promotion_plan
 * @property string|null $code
 * @property AffiliateStatus $status
 * @property string|null $status_note
 * @property CarbonInterface|null $reviewed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([AffiliateProfileObserver::class])]
#[Fillable(['phone', 'promotion_plan'])]
class AffiliateProfile extends Model
{
    /** @use HasFactory<AffiliateProfileFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => AffiliateStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Riwayat poin, satu baris per pesanan selesai.
     *
     * @return HasMany<AffiliatePoint, $this>
     */
    public function points(): HasMany
    {
        return $this->hasMany(AffiliatePoint::class);
    }

    /**
     * Pesanan yang memakai kode referral affiliate ini.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pengajuan kode referral (kode pertama atau ganti kode).
     *
     * @return HasMany<AffiliateCodeRequest, $this>
     */
    public function codeRequests(): HasMany
    {
        return $this->hasMany(AffiliateCodeRequest::class);
    }

    public function isApproved(): bool
    {
        return $this->status === AffiliateStatus::Approved;
    }

    /**
     * Kode disimpan dengan huruf besar tanpa spasi di pinggir.
     */
    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }
}
