<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function checkoutShopper(): User
{
    $user = User::factory()->create(['name' => 'Siti Aminah']);
    $product = Product::factory()->create(['name' => 'Tas Kanvas', 'price' => 25000, 'stock' => 10]);

    app(CartService::class)->add($user, $product, 2);

    return $user;
}

function checkoutOrderFor(User $user): Order
{
    return Order::forceCreate([
        'user_id' => $user->id,
        'order_number' => 'INV-'.Str::upper(Str::random(10)),
        'status' => OrderStatus::Pending->value,
        'total_amount' => 75000,
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
    ]);
}

test('the checkout page uses the checkout layout with the steps', function () {
    $user = checkoutShopper();

    $this->actingAs($user)
        ->get(route('checkout'))
        ->assertOk()
        ->assertSee('Checkout')
        ->assertSee('Pengiriman & pembayaran')
        ->assertSee('Pesanan kamu')
        ->assertSee('Tas Kanvas')
        ->assertSee(Rupiah::format(50000))
        ->assertDontSee('Menu Saya');
});

test('the checkout page sends an empty cart back to the cart', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::shop.checkout')->assertRedirect(route('cart'));
});

test('placing an order leads to the success page', function () {
    $user = checkoutShopper();
    $this->actingAs($user);

    $component = Livewire::test('pages::shop.checkout')
        ->set('recipient_name', 'Siti Aminah')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Melati No. 5')
        ->set('city', 'Bandung')
        ->set('province', 'Jawa Barat')
        ->set('postal_code', '40111')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::query()->latest('id')->first();

    expect($order)->not->toBeNull()
        ->and($order->total_amount)->toBe(50000);

    $component->assertRedirect(route('checkout.success', $order));
});

test('the success page shows the order details', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah']);
    $order = checkoutOrderFor($user);

    $this->actingAs($user)
        ->get(route('checkout.success', $order))
        ->assertOk()
        ->assertSee('Pesanan berhasil dibuat')
        ->assertSee($order->order_number)
        ->assertSee(Rupiah::format(75000))
        ->assertSee('Jl. Melati No. 5')
        ->assertSee('Lacak pesanan')
        ->assertSee('Lanjut belanja');
});

test('the success page is hidden from other customers', function () {
    $order = checkoutOrderFor(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('checkout.success', $order))
        ->assertNotFound();
});

test('guests are sent to login from the checkout pages', function () {
    $order = checkoutOrderFor(User::factory()->create());

    $this->get(route('checkout'))->assertRedirect(route('login'));
    $this->get(route('checkout.success', $order))->assertRedirect(route('login'));
});
