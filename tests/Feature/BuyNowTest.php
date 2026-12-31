<?php

use App\Actions\Orders\PlaceOrder;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesOrders;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, CreatesOrders::class);

beforeEach(function () {
    $this->buyer = User::factory()->create();
});

test('buy now orders only that product and leaves the cart untouched', function () {
    $inCart = Product::factory()->createOne(['stock' => 10, 'price' => 50000]);
    $target = Product::factory()->createOne(['stock' => 10, 'price' => 100000]);

    app(CartService::class)->add($this->buyer, $inCart, 2);

    $order = app(PlaceOrder::class)->handle(
        $this->buyer,
        $this->shippingData(),
        null,
        null,
        ['product_id' => $target->id, 'quantity' => 3],
    );

    expect($order->total_amount)->toBe(300000)
        ->and($order->items)->toHaveCount(1)
        ->and($target->fresh()->stock)->toBe(7)
        ->and($inCart->fresh()->stock)->toBe(10)
        ->and(CartItem::count())->toBe(1)
        ->and(CartItem::first()->quantity)->toBe(2);
});

test('buy now works with an empty cart', function () {
    $target = Product::factory()->createOne(['stock' => 5, 'price' => 20000]);

    $order = app(PlaceOrder::class)->handle(
        $this->buyer,
        $this->shippingData(),
        null,
        null,
        ['product_id' => $target->id, 'quantity' => 1],
    );

    expect($order->total_amount)->toBe(20000)
        ->and(Order::count())->toBe(1);
});

test('buy now is rejected when stock is not enough and nothing changes', function () {
    $target = Product::factory()->createOne(['stock' => 2, 'price' => 20000]);

    expect(fn () => app(PlaceOrder::class)->handle(
        $this->buyer,
        $this->shippingData(),
        null,
        null,
        ['product_id' => $target->id, 'quantity' => 5],
    ))->toThrow(InvalidArgumentException::class);

    expect($target->fresh()->stock)->toBe(2)
        ->and(Order::count())->toBe(0);
});

test('buy now button stores the product in session and goes to checkout without touching the cart', function () {
    $product = Product::factory()->createOne(['stock' => 10]);

    Livewire::actingAs($this->buyer)
        ->test('pages::shop.product', ['product' => $product])
        ->set('quantity', 3)
        ->call('buyNow')
        ->assertRedirect(route('checkout', ['langsung' => 1]));

    expect(session('buy_now'))->toBe(['product_id' => $product->id, 'quantity' => 3])
        ->and(CartItem::count())->toBe(0);
});

test('guests are sent to login when pressing buy now', function () {
    $product = Product::factory()->createOne(['stock' => 10]);

    Livewire::test('pages::shop.product', ['product' => $product])
        ->call('buyNow')
        ->assertRedirect(route('login'));

    expect(session('buy_now'))->toBeNull();
});

test('admins cannot use buy now', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $product = Product::factory()->createOne(['stock' => 10]);

    Livewire::actingAs($admin)
        ->test('pages::shop.product', ['product' => $product])
        ->call('buyNow');

    expect(session('buy_now'))->toBeNull();
});

test('checkout in buy now mode shows only the chosen product', function () {
    $inCart = Product::factory()->createOne(['stock' => 10, 'price' => 50000, 'name' => 'Barang Keranjang']);
    $target = Product::factory()->createOne(['stock' => 10, 'price' => 100000, 'name' => 'Barang Langsung']);

    app(CartService::class)->add($this->buyer, $inCart, 1);

    session(['buy_now' => ['product_id' => $target->id, 'quantity' => 2]]);

    Livewire::actingAs($this->buyer)
        ->withQueryParams(['langsung' => 1])
        ->test('pages::shop.checkout')
        ->assertSee('Barang Langsung')
        ->assertDontSee('Barang Keranjang')
        ->assertSet('buyNow', true);
});

test('normal checkout still uses the cart even if a buy now session is left over', function () {
    $inCart = Product::factory()->createOne(['stock' => 10, 'price' => 50000, 'name' => 'Barang Keranjang']);
    $left = Product::factory()->createOne(['stock' => 10, 'price' => 100000, 'name' => 'Barang Sisa']);

    app(CartService::class)->add($this->buyer, $inCart, 1);

    session(['buy_now' => ['product_id' => $left->id, 'quantity' => 1]]);

    Livewire::actingAs($this->buyer)
        ->test('pages::shop.checkout')
        ->assertSee('Barang Keranjang')
        ->assertDontSee('Barang Sisa')
        ->assertSet('buyNow', false);
});
