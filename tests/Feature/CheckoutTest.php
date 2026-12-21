<?php

use App\Actions\Orders\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->cart = app(CartService::class);
});

test('placing an order reduces stock and clears the cart', function () {
    $a = Product::factory()->create(['stock' => 10, 'price' => 100000]);
    $b = Product::factory()->create(['stock' => 5, 'price' => 50000]);

    $this->cart->add($this->user, $a, 3);
    $this->cart->add($this->user, $b, 2);

    $order = app(PlaceOrder::class)->handle($this->user, $this->shippingData());

    expect($order->user_id)->toBe($this->user->id)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total_amount)->toBe(400000)
        ->and($order->items)->toHaveCount(2)
        ->and($a->fresh()->stock)->toBe(7)
        ->and($b->fresh()->stock)->toBe(3)
        ->and(CartItem::count())->toBe(0);
});

test('order items keep the price and name from the time of purchase', function () {
    $product = Product::factory()->create(['stock' => 10, 'price' => 100000, 'name' => 'Nama Lama']);

    $order = $this->placeOrderFor($this->user, $product, 2);

    $product->update(['price' => 999000, 'name' => 'Nama Baru']);

    $item = $order->items()->first();

    expect($item->price)->toBe(100000)
        ->and($item->product_name)->toBe('Nama Lama')
        ->and($item->subtotal())->toBe(200000);
});

test('shipping details are copied to the order', function () {
    $order = $this->placeOrderFor($this->user, Product::factory()->create());

    expect($order->recipient_name)->toBe('Penerima Uji')
        ->and($order->city)->toBe('Semarang')
        ->and($order->postal_code)->toBe('50132');
});

test('nothing changes when one product lacks stock', function () {
    $a = Product::factory()->create(['stock' => 10, 'price' => 100000]);
    $b = Product::factory()->create(['stock' => 5, 'price' => 50000]);

    $this->cart->add($this->user, $a, 2);
    $this->cart->add($this->user, $b, 3);

    // Stok berkurang setelah barang masuk keranjang.
    $b->update(['stock' => 1]);

    expect(fn () => app(PlaceOrder::class)->handle($this->user, $this->shippingData()))
        ->toThrow(InvalidArgumentException::class, 'tersisa 1');

    expect(Order::count())->toBe(0)
        ->and($a->fresh()->stock)->toBe(10)
        ->and($b->fresh()->stock)->toBe(1)
        ->and($this->cart->items($this->user))->toHaveCount(2);
});

test('the last unit can only be bought once', function () {
    $product = Product::factory()->create(['stock' => 1]);
    $other = User::factory()->create();

    $this->cart->add($this->user, $product);
    $this->cart->add($other, $product);

    app(PlaceOrder::class)->handle($this->user, $this->shippingData());

    expect(fn () => app(PlaceOrder::class)->handle($other, $this->shippingData()))
        ->toThrow(InvalidArgumentException::class);

    expect($product->fresh()->stock)->toBe(0)
        ->and(Order::count())->toBe(1);
});

test('an empty cart cannot be checked out', function () {
    expect(fn () => app(PlaceOrder::class)->handle($this->user, $this->shippingData()))
        ->toThrow(InvalidArgumentException::class, 'kosong');

    expect(Order::count())->toBe(0);
});

test('a product deactivated after being added blocks checkout', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $this->cart->add($this->user, $product, 2);

    $product->update(['is_active' => false]);

    expect(fn () => app(PlaceOrder::class)->handle($this->user, $this->shippingData()))
        ->toThrow(InvalidArgumentException::class, 'tidak tersedia');

    expect($product->fresh()->stock)->toBe(10)
        ->and(Order::count())->toBe(0);
});

test('each order gets its own order number', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $first = $this->placeOrderFor($this->user, $product);
    $second = $this->placeOrderFor($this->user, $product);

    expect($first->order_number)->toStartWith('INV-')
        ->and($second->order_number)->not->toBe($first->order_number);
});

test('the checkout page redirects to the cart when it is empty', function () {
    $this->actingAs($this->user)
        ->get(route('checkout'))
        ->assertRedirect(route('cart'));
});

test('the checkout page lists the cart items', function () {
    $product = Product::factory()->create(['name' => 'Tas Uji Coba']);
    $this->cart->add($this->user, $product);

    $this->actingAs($this->user)
        ->get(route('checkout'))
        ->assertOk()
        ->assertSee('Tas Uji Coba');
});
