<?php

namespace App\Models;

use App\Enums\AffiliateCodeRequestStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan kode referral (kode pertama atau ganti kode) yang menunggu keputusan admin.
 *
 * @property int $id
 * @property int $affiliate_profile_id
 * @property string $code
 * @property AffiliateCodeRequestStatus $status
 * @property string|null $status_note
 * @property CarbonInterface|null $reviewed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class AffiliateCodeRequest extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => AffiliateCodeRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AffiliateProfile, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
    }
}
