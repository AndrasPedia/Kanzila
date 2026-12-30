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
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function commissionSeller(): User
{
    $user = User::factory()->create();
    SellerProfile::factory()->for($user)->state(['status' => 'approved'])->create();

    return $user->fresh();
}

/**
 * Pesanan dari toko penjual (kalau $seller diisi) atau dari toko admin (kalau null).
 */
function commissionOrder(?User $seller, int $price = 100000): Order
{
    $attributes = [
        'approval_status' => 'approved',
        'price' => $price,
        'stock' => 10,
        'is_active' => true,
    ];

    if ($seller !== null) {
        $attributes['seller_profile_id'] = $seller->sellerProfile->id;
    }

    $product = Product::factory()->create($attributes);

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

function commissionAdvance(Order $order, OrderStatus ...$steps): Order
{
    $action = app(UpdateOrderStatus::class);

    foreach ($steps as $step) {
        $order = $action->handle($order, $step);
    }

    return $order->fresh();
}

function commissionComplete(Order $order): Order
{
    return commissionAdvance($order, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed);
}

// --- Perhitungan ---

test('the commission is rounded half up to whole rupiah', function () {
    expect(Order::commissionFor(100000, 5.0))->toBe(5000)
        ->and(Order::commissionFor(33333, 2.5))->toBe(833)
        ->and(Order::commissionFor(10, 5.0))->toBe(1)
        ->and(Order::commissionFor(9, 5.0))->toBe(0)
        ->and(Order::commissionFor(123456, 0.0))->toBe(0);
});

// --- Pengaturan ---

test('the admin can set the commission rate', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->assertSet('commissionRate', '0')
        ->set('commissionRate', '7,5')
        ->call('save')
        ->assertHasNoErrors();

    expect(StoreSettings::commissionRate())->toBe(7.5);

    Livewire::test('pages::admin.store-settings')->assertSet('commissionRate', '7.5');
});

test('invalid commission rates are rejected', function (string $value) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.store-settings')
        ->set('commissionRate', $value)
        ->call('save')
        ->assertHasErrors('commissionRate');

    expect(StoreSettings::commissionRate())->toBe(0.0);
})->with(['abc', '-1', '51', '2.555']);

// --- Penetapan komisi ---

test('a completed seller order gets the commission at the current rate', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $order = commissionOrder(commissionSeller());

    expect($order->commission_amount)->toBeNull();

    $order = commissionComplete($order);

    expect($order->commission_rate)->toBe(10.0)
        ->and($order->commission_amount)->toBe(10000)
        ->and($order->sellerNet())->toBe(90000);
});

test('the commission is based on the total after the voucher', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $order = commissionOrder(commissionSeller());
    $order->forceFill(['discount_amount' => 20000, 'total_amount' => 80000])->save();

    $order = commissionComplete($order);

    expect($order->commission_amount)->toBe(8000)
        ->and($order->sellerNet())->toBe(72000);
});

test('no commission is set before the order is completed', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $order = commissionAdvance(
        commissionOrder(commissionSeller()),
        OrderStatus::Processing,
        OrderStatus::Shipped,
    );

    expect($order->commission_amount)->toBeNull()
        ->and($order->commission_rate)->toBeNull();
});

test('cancelled orders have no commission', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $order = commissionAdvance(commissionOrder(commissionSeller()), OrderStatus::Cancelled);

    expect($order->commission_amount)->toBeNull();
});

test('orders from the admin store have no commission', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $order = commissionComplete(commissionOrder(null));

    expect($order->commission_amount)->toBeNull()
        ->and($order->status)->toBe(OrderStatus::Completed);
});

test('a later rate change does not touch orders that are already settled', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $first = commissionComplete(commissionOrder(commissionSeller()));

    StoreSettings::put(['commission_rate' => '20']);

    $second = commissionComplete(commissionOrder(commissionSeller()));

    expect($first->fresh()->commission_amount)->toBe(10000)
        ->and($first->fresh()->commission_rate)->toBe(10.0)
        ->and($second->commission_amount)->toBe(20000)
        ->and($second->commission_rate)->toBe(20.0);
});

test('a zero rate settles the order with no commission', function () {
    $order = commissionComplete(commissionOrder(commissionSeller()));

    expect($order->commission_amount)->toBe(0)
        ->and($order->sellerNet())->toBe(100000);
});

// --- Tampilan ---

test('the seller dashboard shows what the seller receives', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $seller = commissionSeller();
    commissionComplete(commissionOrder($seller));

    $this->actingAs($seller);

    Livewire::test('pages::seller.dashboard')
        ->assertSee('Komisi toko saat ini')
        ->assertSee(Rupiah::format(100000))
        ->assertSee('Diterima '.Rupiah::format(90000))
        ->assertDontSee('(komisi');
});

test('the seller dashboard hides the commission note when there is none', function () {
    $seller = commissionSeller();

    $this->actingAs($seller);

    Livewire::test('pages::seller.dashboard')->assertDontSee('Komisi toko saat ini');
});

test('the seller order page breaks down the commission', function () {
    StoreSettings::put(['commission_rate' => '10']);

    $seller = commissionSeller();
    $order = commissionComplete(commissionOrder($seller));

    $this->actingAs($seller);

    Livewire::test('pages::seller.orders.show', ['order' => $order])
        ->assertSee('Komisi toko (10%)')
        ->assertSee('Diterima penjual')
        ->assertSee(Rupiah::format(90000));
});

test('the admin sees the commission per store and in total', function () {
    StoreSettings::put(['commission_rate' => '10']);

    commissionComplete(commissionOrder(commissionSeller()));

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Livewire::test('pages::admin.sellers')
        ->set('status', 'all')
        ->assertSee('Total komisi diterima')
        ->assertSee(Rupiah::format(10000))
        ->assertSee('10%');
});
