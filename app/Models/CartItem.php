<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $cart_id
 * @property int $product_id
 * @property int $quantity
 * @property Product $product
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['product_id', 'quantity'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function subtotal(): int
    {
        return $this->product->effectivePrice() * $this->quantity;
    }

    /**
     * Masalah pada item ini (produk tidak tersedia atau stok berkurang), atau null jika aman.
     */
    public function problem(): ?string
    {
        $product = $this->product;

        if ($product->trashed() || ! $product->isAvailable()) {
            return 'Produk ini sudah tidak tersedia.';
        }

        if ($product->stock < 1) {
            return 'Stok habis.';
        }

        if ($this->quantity > $product->stock) {
            return "Stok tersisa {$product->stock}.";
        }

        return null;
    }
}
