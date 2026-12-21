<?php

namespace Tests\Concerns;

use App\Actions\Orders\PlaceOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;

trait CreatesOrders
{
    /**
     * @return array{recipient_name: string, phone: string, shipping_address: string, city: string, province: string, postal_code: string, notes: ?string}
     */
    public function shippingData(): array
    {
        return [
            'recipient_name' => 'Penerima Uji',
            'phone' => '081234567890',
            'shipping_address' => 'Jl. Contoh No. 1',
            'city' => 'Semarang',
            'province' => 'Jawa Tengah',
            'postal_code' => '50132',
            'notes' => null,
        ];
    }

    /**
     * Masukkan produk ke keranjang lalu checkout, persis seperti alur pelanggan.
     */
    public function placeOrderFor(User $user, Product $product, int $quantity = 1): Order
    {
        app(CartService::class)->add($user, $product, $quantity);

        return app(PlaceOrder::class)->handle($user, $this->shippingData());
    }
}
