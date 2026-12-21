<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\CartService;
use App\Services\SellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function orderSeller(string $state = 'approved'): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => $state])->create();

    return $user->fresh();
}

function orderSellerProduct(User $seller, int $price = 100000, int $stock = 10): Product
{
    return Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => $stock,
        'is_active' => true,
    ]);
}

/**
 * @param  array<int, Product>  $products
 */
function orderBuyerWith(array $products): User
{
    $buyer = User::factory()->create();

    foreach ($products as $product) {
        app(CartService::class)->add($buyer, $product, 1);
    }

    return $buyer;
}

/**
 * @return array<string, string|null>
 */
function orderShippingData(): array
{
    return [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ];
}

function orderFor(User $seller): Order
{
    $buyer = orderBuyerWith([orderSellerProduct($seller)]);

    return app(PlaceOrder::class)->handle($buyer, orderShippingData());
}

// --- Pemecahan pesanan saat checkout ---

test('checkout splits the cart into one order per store', function () {
    $sellerA = orderSeller();
    $sellerB = orderSeller();
    $storeProduct = Product::factory()->create(['price' => 50000, 'stock' => 10]);
    $productA = orderSellerProduct($sellerA, 100000);
    $productB = orderSellerProduct($sellerB, 200000);

    $buyer = orderBuyerWith([$productA, $storeProduct, $productB]);

    $first = app(PlaceOrder::class)->handle($buyer, orderShippingData());

    $orders = Order::query()->orderBy('id')->get();

    expect($orders)->toHaveCount(3)
        ->and($first->id)->toBe($orders->first()->id)
        ->and($orders->pluck('checkout_ref')->unique())->toHaveCount(1)
        ->and($orders->first()->checkout_ref)->not->toBeNull()
        ->and($orders->pluck('seller_profile_id')->all())->toBe([null, $sellerA->sellerProfile->id, $sellerB->sellerProfile->id])
        ->and($orders->pluck('total_amount')->all())->toBe([50000, 100000, 200000])
        ->and($orders->pluck('order_number')->unique())->toHaveCount(3)
        ->and($productA->fresh()->stock)->toBe(9)
        ->and($storeProduct->fresh()->stock)->toBe(9)
        ->and($productB->fresh()->stock)->toBe(9)
        ->and($buyer->cart()->first()->items()->count())->toBe(0);
});

test('products from the same store stay in one order', function () {
    $seller = orderSeller();
    $one = orderSellerProduct($seller, 30000);
    $two = orderSellerProduct($seller, 20000);

    $buyer = orderBuyerWith([$one, $two]);

    app(PlaceOrder::class)->handle($buyer, orderShippingData());

    $order = Order::query()->with('items')->firstOrFail();

    expect(Order::count())->toBe(1)
        ->and($order->items)->toHaveCount(2)
        ->and($order->total_amount)->toBe(50000)
        ->and($order->seller_profile_id)->toBe($seller->sellerProfile->id);
});

test('a store only order has no seller', function () {
    $buyer = orderBuyerWith([Product::factory()->create()]);

    $order = app(PlaceOrder::class)->handle($buyer, orderShippingData());

    expect($order->seller_profile_id)->toBeNull()
        ->and($order->checkout_ref)->not->toBeNull();
});

test('a voucher discount is shared in proportion to each order', function () {
    expect(PlaceOrder::allocateDiscount([60000, 40000], 10000))->toBe([6000, 4000]);
});

test('rounding leftovers are handed out one rupiah at a time', function () {
    $result = PlaceOrder::allocateDiscount([3, 3, 3], 4);

    expect($result)->toBe([2, 1, 1])
        ->and(array_sum($result))->toBe(4);
});

test('every order still pays at least one rupiah', function () {
    expect(PlaceOrder::allocateDiscount([1, 1000], 1000))->toBe([0, 999]);
});

test('cancelling one split order only returns its own stock', function () {
    $sellerA = orderSeller();
    $sellerB = orderSeller();
    $productA = orderSellerProduct($sellerA);
    $productB = orderSellerProduct($sellerB);

    $buyer = orderBuyerWith([$productA, $productB]);
    app(PlaceOrder::class)->handle($buyer, orderShippingData());

    $orderA = Order::where('seller_profile_id', $sellerA->sellerProfile->id)->firstOrFail();

    app(UpdateOrderStatus::class)->handle($orderA, OrderStatus::Cancelled);

    expect($productA->fresh()->stock)->toBe(10)
        ->and($productB->fresh()->stock)->toBe(9);
});

test('the success page lists every order of the checkout', function () {
    $sellerA = orderSeller();
    $sellerB = orderSeller();
    $buyer = orderBuyerWith([orderSellerProduct($sellerA), orderSellerProduct($sellerB)]);

    $first = app(PlaceOrder::class)->handle($buyer, orderShippingData());

    $this->actingAs($buyer);

    $component = Livewire::test('pages::shop.checkout-success', ['order' => $first])
        ->assertSee($sellerA->sellerProfile->store_name)
        ->assertSee($sellerB->sellerProfile->store_name)
        ->assertSee('2 pesanan terpisah');

    foreach (Order::pluck('order_number') as $number) {
        $component->assertSee($number);
    }
});

test('the success page is closed to other users', function () {
    $order = orderFor(orderSeller());

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::shop.checkout-success', ['order' => $order])->assertStatus(404);
});

// --- Pesanan masuk penjual ---

test('a seller only sees their own orders', function () {
    $a = orderSeller();
    $b = orderSeller();
    $orderA = orderFor($a);
    $orderB = orderFor($b);

    $this->actingAs($a);

    Livewire::test('pages::seller.orders.index')
        ->assertSee($orderA->order_number)
        ->assertDontSee($orderB->order_number);

    $this->get(route('seller.orders.show', $orderA))->assertOk();
    $this->get(route('seller.orders.show', $orderB))->assertNotFound();
});

test('a seller cannot work on another sellers order', function () {
    $a = orderSeller();
    $b = orderSeller();
    $orderA = orderFor($a);

    $this->actingAs($b);

    Livewire::test('pages::seller.orders.show', ['order' => $orderA])->assertStatus(404);

    expect($orderA->fresh()->status)->toBe(OrderStatus::Pending);
});

test('the seller sees shipping details but not the buyer account email', function () {
    $seller = orderSeller();
    $order = orderFor($seller);

    $this->actingAs($seller);

    Livewire::test('pages::seller.orders.show', ['order' => $order])
        ->assertSee('Siti Aminah')
        ->assertSee('081234567890')
        ->assertSee('Jl. Melati No. 5')
        ->assertDontSee($order->user->email);
});

test('a seller can only move an order forward one step at a time', function () {
    $seller = orderSeller();
    $order = orderFor($seller);

    $this->actingAs($seller);

    $component = Livewire::test('pages::seller.orders.show', ['order' => $order]);

    $component->call('advance', 'shipped');
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    $component->call('advance', 'processing');
    expect($order->fresh()->status)->toBe(OrderStatus::Processing);

    $component->call('advance', 'cancelled');
    expect($order->fresh()->status)->toBe(OrderStatus::Processing);

    $component->call('advance', 'shipped');
    expect($order->fresh()->status)->toBe(OrderStatus::Shipped);

    $component->call('advance', 'completed');
    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)
        ->and($order->statusHistories()->count())->toBe(3);
});

test('a suspended seller can no longer change order status', function () {
    $seller = orderSeller();
    $order = orderFor($seller);

    $this->actingAs($seller);

    $component = Livewire::test('pages::seller.orders.show', ['order' => $order]);

    app(SellerService::class)->suspend($seller->sellerProfile, 'Pelanggaran aturan toko.');
    $this->actingAs($seller->fresh());

    $component->call('advance', 'processing')->assertStatus(403);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('only approved sellers can open the seller order pages', function () {
    $this->get(route('seller.orders.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('seller.orders.index'))->assertForbidden();

    $this->actingAs(orderSeller('suspended'));
    $this->get(route('seller.orders.index'))->assertForbidden();

    $this->actingAs(orderSeller());
    $this->get(route('seller.orders.index'))->assertOk();
});
