<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CartService
{
    public function cartFor(User $user): Cart
    {
        return $user->cart()->firstOrCreate();
    }

    /**
     * Item keranjang pengguna beserta produknya.
     *
     * @return Collection<int, CartItem>
     */
    public function items(User $user): Collection
    {
        return $this->cartFor($user)->items()->with('product.seller')->orderBy('id')->get();
    }

    /**
     * Tambahkan produk ke keranjang. Jika sudah ada, jumlahnya bertambah.
     *
     * @throws InvalidArgumentException jika produk tidak tersedia, milik sendiri, atau melebihi stok
     */
    public function add(User $user, Product $product, int $quantity = 1): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Jumlah minimal 1.');
        }

        DB::transaction(function () use ($user, $product, $quantity) {
            $product = Product::query()->active()->lockForUpdate()->find($product->id);

            if (! $product) {
                throw new InvalidArgumentException('Produk ini sudah tidak tersedia.');
            }

            if ($product->isOwnedBy($user)) {
                throw new InvalidArgumentException('Kamu tidak bisa membeli produk tokomu sendiri.');
            }

            if ($product->stock < 1) {
                throw new InvalidArgumentException('Stok produk ini habis.');
            }

            $cart = $this->cartFor($user);
            $item = $cart->items()->where('product_id', $product->id)->first();
            $inCart = $item === null ? 0 : $item->quantity;
            $newQuantity = $inCart + $quantity;

            $this->assertWithinStock($product, $newQuantity, $inCart);

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                $cart->items()->create(['product_id' => $product->id, 'quantity' => $newQuantity]);
            }
        });
    }

    /**
     * Ubah jumlah sebuah item di keranjang milik pengguna.
     *
     * @throws InvalidArgumentException jika jumlah tidak valid atau melebihi stok
     */
    public function setQuantity(User $user, int $itemId, int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Jumlah minimal 1.');
        }

        $item = $this->cartFor($user)->items()->with('product')->findOrFail($itemId);
        $product = $item->product;

        if ($product->trashed() || ! $product->isAvailable()) {
            throw new InvalidArgumentException('Produk ini sudah tidak tersedia. Hapus dari keranjang.');
        }

        $this->assertWithinStock($product, $quantity);

        $item->update(['quantity' => $quantity]);
    }

    public function remove(User $user, int $itemId): void
    {
        $this->cartFor($user)->items()->whereKey($itemId)->delete();
    }

    private function assertWithinStock(Product $product, int $quantity, int $inCart = 0): void
    {
        if ($quantity <= $product->stock) {
            return;
        }

        $message = "Stok {$product->name} hanya tersisa {$product->stock}.";

        if ($inCart > 0) {
            $message .= " Di keranjang Anda sudah ada {$inCart}.";
        }

        throw new InvalidArgumentException($message);
    }
}
