<?php

namespace App\Models;

use App\Enums\SellerStatus;
use App\Observers\SellerProfileObserver;
use Carbon\CarbonInterface;
use Database\Factories\SellerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $store_name
 * @property string $slug
 * @property string $description
 * @property string $phone
 * @property string|null $logo_path
 * @property SellerStatus $status
 * @property string|null $status_note
 * @property CarbonInterface|null $reviewed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([SellerProfileObserver::class])]
#[Fillable(['store_name', 'slug', 'description', 'phone'])]
class SellerProfile extends Model
{
    /** @use HasFactory<SellerProfileFactory> */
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
            'status' => SellerStatus::class,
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
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_profile_id');
    }

    /**
     * @return HasMany<StoreReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(StoreReview::class);
    }

    public function isApproved(): bool
    {
        return $this->status === SellerStatus::Approved;
    }

    /**
     * URL logo toko, atau null jika belum ada.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }

    /**
     * Huruf pertama nama toko, dipakai bila belum ada logo.
     */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->store_name), 0, 1)) ?: '?';
    }

    /**
     * Buat slug unik dari nama toko.
     */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'toko';
        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
