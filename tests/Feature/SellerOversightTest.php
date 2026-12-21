<?php

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\CartService;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function oversightSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

function oversightOrder(User $seller, int $price = 100000): Order
{
    $product = Product::factory()->create([
        'seller_profile_id' => $seller->sellerProfile->id,
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
    ]);

    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $product, 1);

    return app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Siti Aminah',
        'phone' => '081234567890',
        'shipping_address' => 'Jl. Melati No. 5',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);
}

function oversightComplete(Order $order): void
{
    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $status) {
        app(UpdateOrderStatus::class)->handle($order, $status);
    }
}

function oversightAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

// --- Dashboard penjual ---

test('the seller dashboard counts only the sellers own completed sales', function () {
    $a = oversightSeller();
    $b = oversightSeller();

    oversightComplete(oversightOrder($a, 123000));
    oversightComplete(oversightOrder($b, 456000));

    $this->actingAs($a);

    Livewire::test('pages::seller.dashboard')
        ->assertSee(Rupiah::format(123000))
        ->assertDontSee(Rupiah::format(456000));
});

test('orders that are not completed yet are not counted as sales', function () {
    $seller = oversightSeller();
    oversightOrder($seller, 777000);

    $this->actingAs($seller);

    // Pesanan Pending muncul di daftar terbaru, tapi kedua kartu penjualan tetap nol.
    Livewire::test('pages::seller.dashboard')
        ->assertSee('Menunggu konfirmasi')
        ->assertSeeInOrder([
            'Penjualan bulan ini',
            Rupiah::format(0),
            'Total penjualan',
            Rupiah::format(0),
        ]);
});

test('the dashboard lists recent orders of the seller only', function () {
    $a = oversightSeller();
    $b = oversightSeller();
    $orderA = oversightOrder($a);
    $orderB = oversightOrder($b);

    $this->actingAs($a);

    Livewire::test('pages::seller.dashboard')
        ->assertSee($orderA->order_number)
        ->assertDontSee($orderB->order_number);

    $this->get(route('seller.dashboard'))->assertOk();
});

// --- Admin ---

test('the admin seller page shows products, orders and sales per store', function () {
    $seller = oversightSeller();
    oversightComplete(oversightOrder($seller, 88000));

    $this->actingAs(oversightAdmin());

    Livewire::test('pages::admin.sellers')
        ->set('status', 'all')
        ->assertSee($seller->sellerProfile->store_name)
        ->assertSee(Rupiah::format(88000));
});

test('the admin order list shows the store and can filter by it', function () {
    $a = oversightSeller();
    $b = oversightSeller();
    $orderA = oversightOrder($a);
    $orderB = oversightOrder($b);

    $storeProduct = Product::factory()->create(['stock' => 5]);
    $buyer = User::factory()->create();
    app(CartService::class)->add($buyer, $storeProduct, 1);
    $storeOrder = app(PlaceOrder::class)->handle($buyer, [
        'recipient_name' => 'Budi',
        'phone' => '081200000000',
        'shipping_address' => 'Jl. Kenanga 1',
        'city' => 'Bandung',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'notes' => null,
    ]);

    $this->actingAs(oversightAdmin());

    Livewire::test('pages::admin.orders.index')
        ->assertSee($a->sellerProfile->store_name)
        ->set('seller', (string) $a->sellerProfile->id)
        ->assertSee($orderA->order_number)
        ->assertDontSee($orderB->order_number)
        ->assertDontSee($storeOrder->order_number)
        ->set('seller', 'store')
        ->assertSee($storeOrder->order_number)
        ->assertDontSee($orderA->order_number);
});

test('the admin order detail names the seller', function () {
    $seller = oversightSeller();
    $order = oversightOrder($seller);

    $this->actingAs(oversightAdmin());

    Livewire::test('pages::admin.orders.show', ['order' => $order])
        ->assertSee($seller->sellerProfile->store_name);
});

// --- Pembeli ---

test('customers see which store each order came from', function () {
    $seller = oversightSeller();
    $order = oversightOrder($seller);

    $this->actingAs($order->user);

    Livewire::test('pages::shop.orders.index')->assertSee($seller->sellerProfile->store_name);

    Livewire::test('pages::shop.orders.show', ['order' => $order])
        ->assertSee('Dijual oleh')
        ->assertSee($seller->sellerProfile->store_name);
});
